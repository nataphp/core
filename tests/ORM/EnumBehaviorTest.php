<?php
/**
 * NATAPHP – ORM: the Enum behavior (lists, strategies, the value check of an entity).
 */

namespace Nata\Test\ORM;

use Nata\ORM\Behavior\Enum\EnumSet;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class TicketsTable extends Table {

    const PRIORITY_LOW = 'Low';

    const PRIORITY_HIGH = 'High';

    protected $_table = 'tickets';

    protected $_alias = 'Tickets';

    protected $_matchUnique = false;

    /**
     * A list with its values and one from the class constants.
     *
     * @param array $config Configuration.
     * @return void
     */
    public function initialize($config) {
        parent::initialize($config);
        $this->addBehavior('Enum', ['lists' => [
            'status' => ['values' => ['open' => 'Open', 'closed' => 'Closed']],
            'priority' => ['strategy' => 'const', 'allowEmpty' => true],
        ]]);
    }
}

class EnumBehaviorTest extends OrmTestCase {

    private ?Table $_tickets = null;

    protected function schema(): array {
        return [
            "CREATE TABLE tickets (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(50), status VARCHAR(20) NULL, priority VARCHAR(20) NULL)",
        ];
    }

    private function tickets(): Table {
        return $this->_tickets ??= TableRegistry::get('Tickets', ['className' => TicketsTable::class]);
    }

    public function testAListWithItsValues(): void {
        $status = $this->tickets()->enum('status');
        $this->assertInstanceOf(EnumSet::class, $status);
        $this->assertSame(['open', 'closed'], array_keys($status->get()));
        $this->assertSame('Closed', $status->get('closed')->text);
        $this->assertNull($status->get('lost'));
        $this->assertTrue($status->isValid('open'));
        $this->assertFalse($status->isValid('lost'));
    }

    public function testAListFromTheClassConstants(): void {
        $priority = $this->tickets()->enum('priority');
        $this->assertSame(['low' => 'Low', 'high' => 'High'], array_map(fn($item) => $item->text, $priority->get()));
    }

    public function testEveryList(): void {
        $this->assertSame(['status', 'priority'], array_keys($this->tickets()->enum()));
    }

    public function testFilterAndExcept(): void {
        $status = $this->tickets()->enum('status');
        $this->assertSame(['open'], array_keys($status->filter(['open'])->get()));
        $this->assertSame(['closed'], array_keys($status->except(['open'])->get()));
    }

    public function testAnEntityGetsTheTextOfItsValue(): void {
        $ticket = $this->tickets()->newEntity(['title' => 'a', 'status' => 'open']);
        $this->assertSame('Open', $ticket->status_text);
    }

    public function testAnInvalidValueIsAnErrorAndIsNotSaved(): void {
        $ticket = $this->tickets()->newEntity(['title' => 'a', 'status' => 'lost']);
        $this->assertNotEmpty($ticket->errors('status'));
        $this->assertFalse($this->tickets()->save($ticket));
        $this->assertSame(0, (int)$this->db->fetchOne('SELECT COUNT(*) FROM tickets'));
    }

    public function testTheTextIsNotAColumn(): void {
        $ticket = $this->tickets()->save(['title' => 'a', 'status' => 'closed']);
        $this->assertSame('closed', $this->db->fetchOne('SELECT status FROM tickets WHERE id = ?', [$ticket->id]));
    }

    public function testTheTextOfARowReadFromTheDatabase(): void {
        $this->db->executeStatement("INSERT INTO tickets (title, status) VALUES ('b', 'closed')");
        $this->assertSame('Closed', $this->tickets()->find()->first()->status_text);
    }

    public function testAnUnknownListThrows(): void {
        $this->expectException(\Exception::class);
        $this->tickets()->enum('nothing');
    }

    public function testAllowEmptyAcceptsAnEmptyValue(): void {
        // a form with nothing chosen posts an empty string
        $ticket = $this->tickets()->newEntity(['title' => 'a', 'priority' => '']);
        $this->assertEmpty($ticket->errors('priority'));
        $this->assertNotFalse($this->tickets()->save($ticket));
        $this->assertNull($this->db->fetchOne("SELECT priority FROM tickets"));
    }

    public function testWithoutAllowEmptyAnEmptyValueIsAnError(): void {
        $ticket = $this->tickets()->newEntity(["title" => "a", "status" => ""]);
        $this->assertNotEmpty($ticket->errors("status"));
    }

    public function testTheErrorMessageOfAList(): void {
        $tickets = TableRegistry::get("Others", ["table" => "tickets"]);
        $tickets->addBehavior("Enum", ["lists" => ["status" => ["values" => ["open" => "Open"], "errorMessage" => "Choose a status"]]]);
        $ticket = $tickets->newEntity(["title" => "a", "status" => "lost"]);
        $this->assertSame(["Choose a status"], array_values((array)$ticket->errors("status")));
    }

    public function testGetText(): void {
        $this->assertSame("Closed", $this->tickets()->getText("status", "closed"));
        $this->assertNull($this->tickets()->getText("status", "lost"));
    }
}
