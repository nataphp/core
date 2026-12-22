<?php
/**
 * NATAPHP – ORM: the Translate behavior (reading in the current locale, the
 * fallbacks, saving translations).
 */

namespace Nata\Test\ORM;

use Nata\I18n\I18n;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class TranslateBehaviorTest extends OrmTestCase {

    private string $_locale;

    protected function setUp(): void {
        parent::setUp();
        $this->_locale = (string)I18n::locale();
    }

    protected function tearDown(): void {
        I18n::locale($this->_locale);
        parent::tearDown();
    }

    protected function schema(): array {
        return [
            'CREATE TABLE holidays (id INTEGER PRIMARY KEY AUTOINCREMENT, day VARCHAR(10), name VARCHAR(100) NULL)',
            'CREATE TABLE holidays_i18n (id INTEGER PRIMARY KEY AUTOINCREMENT, locale VARCHAR(6) NOT NULL, field VARCHAR(50) NOT NULL, content TEXT NULL, holiday_id INTEGER NOT NULL, created DATETIME NULL, updated DATETIME NULL)',
            'CREATE UNIQUE INDEX holidays_i18n_unique ON holidays_i18n (locale, field, holiday_id)',
            "INSERT INTO holidays (day, name) VALUES ('12-25', 'Natal'), ('01-01', 'Ano Novo')",
            "INSERT INTO holidays_i18n (locale, field, content, holiday_id) VALUES ('en', 'name', 'Christmas', 1), ('pt', 'name', 'Natal', 1), ('pt', 'name', 'Ano Novo', 2), ('fr', 'name', 'Noël', 1)",
        ];
    }

    private function holidays(): Table {
        $holidays = TableRegistry::get('Holidays');
        if (!$holidays->hasBehavior('Translate')) {
            $holidays->addBehavior('Translate', ['fields' => ['name'], 'defaultLocale' => 'pt', 'translationTable' => 'HolidaysI18n']);
        }
        return $holidays;
    }

    private function names(): array {
        return $this->column($this->holidays()->find()->order('Holidays.id'), 'name');
    }

    public function testReadsTheCurrentLocale(): void {
        I18n::locale('en');
        $this->assertSame('Christmas', $this->holidays()->get(1)->name);
    }

    public function testAMissingTranslationFallsBackToTheDefaultLocale(): void {
        I18n::locale('en');
        $this->assertSame(['Christmas', 'Ano Novo'], $this->names());
    }

    public function testTheLocaleCanChangeWithinARequest(): void {
        I18n::locale('en');
        $this->assertSame(['Christmas', 'Ano Novo'], $this->names());
        I18n::locale('fr');
        $this->assertSame(['Noël', 'Ano Novo'], $this->names());
        I18n::locale('pt');
        $this->assertSame(['Natal', 'Ano Novo'], $this->names());
    }

    public function testSavingATranslation(): void {
        I18n::locale('pt');
        $holiday = $this->holidays()->get(2);
        $holiday->translation('en')->set('name', 'New Year');
        $this->holidays()->save($holiday);

        $this->assertSame('New Year', $this->db->fetchOne("SELECT content FROM holidays_i18n WHERE locale = 'en' AND holiday_id = 2"));
        I18n::locale('en');
        $this->assertSame(['Christmas', 'New Year'], $this->names());
    }

    public function testChangingATranslationUpdatesItsRow(): void {
        I18n::locale('pt');
        $holiday = $this->holidays()->get(1);
        $holiday->translation('en')->set('name', 'Christmas Day');
        $this->holidays()->save($holiday);

        $this->assertSame(['Christmas Day'], $this->dbColumn("SELECT content FROM holidays_i18n WHERE locale = 'en' AND holiday_id = 1"));
    }

    public function testAFieldGivenByLocale(): void {
        I18n::locale('pt');
        $holiday = $this->holidays()->save(['day' => '05-01', 'name' => ['pt' => 'Dia do Trabalhador', 'en' => 'Labour Day']]);

        I18n::locale('en');
        $this->assertSame('Labour Day', $this->holidays()->get($holiday->id)->name);
        I18n::locale('pt');
        $this->assertSame('Dia do Trabalhador', $this->holidays()->get($holiday->id)->name);
    }

    public function testFilteringAndSortingByTheTranslatedField(): void {
        I18n::locale('en');
        $this->assertSame(['Ano Novo', 'Christmas'], $this->column($this->holidays()->find()->order(['name' => 'ASC']), 'name'));
    }

    public function testATranslationWithQuotesIsNotSql(): void {
        I18n::locale('pt');
        $holiday = $this->holidays()->get(2);
        $holiday->translation('en')->set('name', "New Year's Day");
        $this->holidays()->save($holiday);

        I18n::locale('en');
        $this->assertSame("New Year's Day", $this->holidays()->get(2)->name);
    }

    public function testFilteringAndSortingByTheTranslation(): void {
        $holidays = $this->holidays();
        I18n::locale('en');

        $query = $holidays->find();
        $query->where(fn($exp) => $exp->eq($holidays->translated('name', $query), 'Christmas'));
        $this->assertSame([1], $this->column($query, 'id'));

        $query = $holidays->find();
        $query->where(fn($exp) => $exp->like($holidays->translated('name', $query), '%No%'));
        $this->assertSame([2], $this->column($query, 'id'), 'Ano Novo, the fallback to the default locale');

        I18n::locale('fr');
        $query = $holidays->find();
        $query->where(fn($exp) => $exp->eq($holidays->translated('name', $query), 'Noël'));
        $this->assertSame([1], $this->column($query, 'id'));
    }

    public function testTheTranslationTableIsSetUpOnce(): void {
        $holidays = $this->holidays();
        $this->assertSame($holidays->translationTable(), $holidays->translationTable());
    }

    public function testLocaleKeysInAnySpelling(): void {
        I18n::locale('pt');
        $holiday = $this->holidays()->save(['day' => '06-10', 'name' => ['PT' => 'Dia de Portugal', 'en_GB' => 'Portugal Day']]);

        I18n::locale('en-gb');
        $this->assertSame('Portugal Day', $this->holidays()->get($holiday->id)->name);
        I18n::locale('pt');
        $this->assertSame('Dia de Portugal', $this->holidays()->get($holiday->id)->name);
    }
}
