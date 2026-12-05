<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Console\ProcessManager\System;

use DateTime;
use Nata\Collection\Collection;
use Nata\Console\ProcessManager\Process;
use Nata\Console\ProcessManager\System;
use Nata\I18n\Time;

class Windows extends System {

/**
 * Get process by it's ID.
 *
 * @param int $pid Process ID
 * @return Process
 */
    public function get(int $pid): ?Process {
        return $this->find((string)$pid)->filter(function ($process) use ($pid) {
            return $process->getId() === $pid;
        })->first();
    }

/**
 * List processes.
 *
 * @return Collection
 */
    public function list(): Collection {
        return $this->_getProcesses();
    }

/**
 * Find processes by given PID, PPID or command.
 *
 * @param string|array $keyword(s)
 * @return Collection
 */
    public function find(string|array $keywords): Collection {
        $runningProcesses = $this->_getProcesses();
        $found = [];
        foreach ((array)$keywords as $keyword) {
            foreach ($runningProcesses as $process) {
                // A number is a PID or PPID (it used to go on to the command
                // check too, so a PID was never found); anything else is
                // part of the command
                if (is_numeric($keyword)) {
                    $matches = $process->getId() == $keyword || $process->getPpid() == $keyword;
                } else {
                    $matches = stripos($process->getCommand(), (string)$keyword) !== false;
                }

                if ($matches) {
                    $found[] = $process;
                }
            }
        }

        return new Collection($found);
    }

/**
 * Check if process ir running by providing PID or Process instance.
 *
 * @param int|Process
 * @return bool
 */
    public function isRunning(int|Process $process): bool {
        if ($process instanceof Process) {
            $process = $process->getId();
        }

        if (!($process > 0)) {
            return false;
        }

        // tasklist is quick; its CSV has the PID quoted in the second column
        exec(sprintf('tasklist /FI "PID eq %d" /FO CSV /NH', $process), $output);

        return str_contains(implode("\n", $output), sprintf(',"%d",', $process));
    }

/**
 * Kill given process instance or PID.
 *
 * @param int|Process $process Process
 * @return bool
 */
    public function kill(int|Process $process): bool {
        if ($process instanceof Process) {
            $process = $process->getId();
        }

        if (!($process > 0)) {
            return false;
        }

        exec(sprintf('taskkill /PID %d /F 2>NUL', $process), $output, $code);

        return $code === 0;
    }

/**
 * Running processes.
 *
 * wmic, the only source before, is not in recent Windows (11 24H2 and
 * later): the list was always empty, so the cron lock never saw a running
 * job. The processes come from CIM (PowerShell), and from wmic if there is
 * no PowerShell.
 *
 * @return Collection
 */
    protected function _getProcesses(): Collection {
        $processes = $this->_getCimProcesses();
        if ($processes === null) {
            $processes = $this->_getWmicProcesses();
        }

        return new Collection($processes);
    }

/**
 * Processes from Get-CimInstance Win32_Process.
 *
 * @return array|null Processes, or null when PowerShell gave nothing
 */
    protected function _getCimProcesses(): ?array {
        $script = "Get-CimInstance Win32_Process | Select-Object ProcessId,ParentProcessId,WorkingSetSize,CommandLine,"
            . "@{n='Start';e={if(\$_.CreationDate){\$_.CreationDate.ToString('yyyy-MM-dd HH:mm:ss')}}} | ConvertTo-Json -Compress";
        exec('powershell -NoProfile -NonInteractive -Command "' . $script . '" 2>NUL', $output, $code);

        $rows = $code === 0 ? json_decode(implode('', $output), true) : null;
        if (!is_array($rows)) {
            return null;
        }
        if (isset($rows['ProcessId'])) {
            $rows = [$rows];
        }

        $processes = [];
        foreach ($rows as $row) {
            $processes[] = new Process([
                'command' => (string)($row['CommandLine'] ?? ''),
                'pid' => (int)$row['ProcessId'],
                'ppid' => (int)$row['ParentProcessId'],
                'memory' => $row['WorkingSetSize'] ?? null,
                'startTime' => !empty($row['Start']) ? new Time($row['Start']) : null
            ]);
        }

        return $processes;
    }

/**
 * Processes from wmic (older Windows).
 *
 * @return array Processes
 */
    protected function _getWmicProcesses(): array {
        exec('wmic process get commandline,creationdate,processid,parentprocessid,workingsetsize /format:csv 2>NUL', $output);

        $processes = [];
        foreach ($output as $line) {
            $line = trim($line);
            // Skip the header lines
            if (empty($line) || str_contains($line, '===') || str_contains($line, 'ParentProcessId')) {
                continue;
            }

            // Node,CommandLine,CreationDate,ProcessId,ParentProcessId,WorkingSetSize:
            // the command may have commas, so the columns are read from the end
            $columns = array_reverse(explode(',', $line));
            $memory = array_shift($columns);
            $parentId = array_shift($columns);
            $pid = array_shift($columns);
            $creationDate = array_shift($columns);
            array_pop($columns);
            $cmd = implode(',', array_reverse($columns));

            $processes[] = new Process([
                'command' => $cmd,
                'pid' => (int)$pid,
                'ppid' => (int)$parentId,
                'memory' => $memory,
                'startTime' => $this->_parseStartTime($creationDate)
            ]);
        }

        return $processes;
    }

/**
 * Parse the start time of a process.
 *
 * @param string $startTime
 * @return Time
 */
    protected function _parseStartTime(string $startTime): ?Time {
        if (strpos($startTime, '.') === false) {
            return null;
        }

        // Extract date components
        $year = substr($startTime, 0, 4);
        $month = substr($startTime, 4, 2);
        $day = substr($startTime, 6, 2);
        $hour = substr($startTime, 8, 2);
        $minute = substr($startTime, 10, 2);
        $second = substr($startTime, 12, 2);
        $microsecond = substr($startTime, 15, 6);
        $offset = substr($startTime, 21);

        // Construct a DateTime object
        $date = DateTime::createFromFormat('YmdHis.uO', $year . $month . $day . $hour . $minute . $second . '.' . $microsecond . $offset);
        return $date ? new Time($date->format('Y-m-d H:i:s.uO')) : null;
    }

}
