<?php
/**
 * Bugs the form tests know about. A case listed here that fails is marked
 * incomplete with the bug's id, so the suite stays green and the bug stays
 * visible; a listed case that passes fails, so the entry is removed when the
 * bug is fixed.
 *
 * Ids: FORM-<n>. The list of bugs with their causes is
 * docs/proposals/form-api-review.md (API) and the "Known issue" notes of
 * docs/form/ (elements).
 */

namespace Nata\Test\Form\Support;

use ErrorException;
use PHPUnit\Framework\IncompleteTestError;
use Throwable;

trait KnownIssues {

/**
 * Bug id => what is wrong. Keep in step with the cases below.
 *
 * @var array<string, string>
 */
    protected static array $_issues = [
        'FORM-1' => 'htmlTag: HtmlTag::render() is incompatible with Element::render(array $options = []): fatal error when the class loads',
        'FORM-2' => 'language: Language::_catalog() calls L10n::catalog() without an argument: TypeError when the element is built',
        'FORM-3' => 'number: no _formatValue(); in a locale with "." for thousands, the model\'s 1234.56 is shown as 1234.56 and read back as 123456',
        'FORM-4' => 'date/datetime with a non-ISO dateFormat and the picker: the field is type="date" with a d/m/Y value, which the browser drops',
        'FORM-5' => 'country: with valueAsKey(true) the options post the list index, not the country code',
        'FORM-6' => 'checkbox list: the hidden companion\'s "" stays in the posted list ([\'\', \'b\'], or [\'\'] with nothing checked)',
        'FORM-7' => 'a field that is not posted (disabled, static) sets the model property to null',
        'FORM-8' => 'gender/yesno: options are loaded only at render, so a posted value is never checked against them',
        'FORM-9' => 'timezone: the server timezone is always preselected, even for an empty value',
        'FORM-11' => 'datetime: a date part with "/" is refused even in its own dateFormat (trailing space in the format, Validation::date)',
        'FORM-12' => 'time: no parse; the model gets the text as typed, and "9:05" is refused',
        'FORM-13' => 'color/range: the browser cannot leave these inputs empty, so an empty value comes back as #000000 or the middle of the range',
        'FORM-14' => 'input with maxLength cuts the value it shows, so an over-long model value is saved cut',
        'FORM-15' => '__toString() of an option element with an empty value throws a TypeError',
        'FORM-16' => 'optgroups on checkbox or radio: OptionGroup::id() does not exist',
        'FORM-20' => 'Form: an option given as false in the configuration is ignored (\'ajax\' => false, \'clear\' => false, \'disable\' => false)',
        'FORM-21' => 'Form: the <form> attributes are built once; ajax(), action(), method() and disable() called after that change nothing',
        'FORM-22' => 'Form: invalidate() in afterValidation() shows the error but isValid() stays true',
        'FORM-23' => 'Form: invalidate() finds only the form\'s own elements, not those of a fieldset or a group row',
        'FORM-24' => 'Form: the JSON isValid stays true for an error set later on an element of a fieldset or a group',
        'FORM-25' => 'Form: add(\'name\', [config]) makes a group, not an element',
        'FORM-26' => 'Form: addElement(), addFieldset(), addGroup() and addButton() return nothing',
        'FORM-27' => 'Form component: get() twice for the same form throws',
        'FORM-28' => 'Form: _csrfToken and ___timestamp are set on the entity',
        'FORM-29' => 'Form: valid fields are set on the entity even when the form is invalid (4.0)',
        'FORM-30' => 'Form: submittedData() changes the Request (removes the form\'s key)',
        'FORM-31' => 'Form: render() with fieldsets leaves out the form\'s own elements, _csrfToken included',
        'FORM-32' => 'Form: a request with $_FILES and no allowFiles is invalid with no message anywhere',
        'FORM-33' => 'Form: flattenData never reaches the elements; names keep the form prefix while the request is read flat',
        'FORM-34' => 'Form: an unknown element key falls back to the base Element silently and fails only when rendered',
        'FORM-35' => 'decimal: min and max are not checked on the server',
        'FORM-36' => 'month: the Ym regex refuses years before 2000',
        'FORM-37' => 'postal: the pt/br/mz patterns are not anchored, so "x1000-001y" is valid for pt',
        'FORM-39' => 'textarea: the browser posts line breaks as \r\n and the model gets them so: saving without a change changes the text',
        'FORM-40' => 'gender: with valueAsKey(true) its options are inverted: it posts "Male"/"Female" and never shows the model\'s value as selected',
    ];

/**
 * Run a case; when it is listed in $known, expect it to fail.
 *
 * @param string|null $issue The bug id this case is known to fail by, or null
 * @param callable $test The case
 * @return void
 */
    protected function _known(?string $issue, callable $test): void {
        if ($issue === null) {
            $this->_strict($test);
            return;
        }
        if (!isset(self::$_issues[$issue])) {
            $this->fail("Unknown issue $issue: add it to KnownIssues::\$_issues");
        }

        try {
            $this->_strict($test);
        } catch (IncompleteTestError $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->markTestIncomplete($issue . ': ' . self::$_issues[$issue] . "\n  " . get_class($e) . ': ' . strtok($e->getMessage(), "\n"));
        }
        $this->fail("$issue no longer fails here: the bug is fixed, remove it from this case (and from KnownIssues when no case uses it). " . self::$_issues[$issue]);
    }

/**
 * Run a case with every PHP warning, notice and deprecation as an error.
 */
    protected function _strict(callable $test): void {
        set_error_handler(function (int $severity, string $message, string $file, int $line) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $test();
        } finally {
            restore_error_handler();
        }
    }

}
