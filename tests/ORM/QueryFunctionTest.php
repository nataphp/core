<?php
/**
 * NATAPHP – ORM: SQL functions with $query->func(), in select, conditions,
 * having and order, and their arguments never reaching the SQL as values.
 */

namespace Nata\Test\ORM;

use Doctrine\DBAL\Connection as DoctrineConnection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use InvalidArgumentException;
use Nata\Database\Connection;
use Nata\Database\Query\QueryFunction;
use Nata\Database\Query\QueryFunction\MySql;
use Nata\Database\Query\QueryFunction\Sqlite;
use Nata\Database\Query\FunctionExpression;
use Nata\Database\Query\QueryExpression;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class QueryFunctionTest extends OrmTestCase {

    protected function schema(): array {
        return [
            'CREATE TABLE customers (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50), city VARCHAR(50) NULL)',
            'CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER, total INTEGER, status VARCHAR(20))',
            "INSERT INTO customers (name, city) VALUES ('Ana', 'Porto'), ('Bruno', NULL), ('Carla', 'Braga')",
            "INSERT INTO orders (customer_id, total, status) VALUES (1, 10, 'paid'), (1, 30, 'paid'), (1, 5, 'open'), (2, 50, 'paid')",
        ];
    }

    private function orders(): Table {
        return TableRegistry::get('Orders');
    }

    private function customers(): Table {
        return TableRegistry::get('Customers');
    }

    public function testAggregates(): void {
        $query = $this->orders()->find();
        $func = $query->func();
        $row = $query->select([
            'n' => $func->count(),
            'customers' => $func->count('Orders.customer_id', true),
            'total' => $func->sum('Orders.total'),
            'average' => $func->avg('total'),
            'least' => $func->min('Orders.total'),
            'most' => $func->max('Orders.total'),
        ])->first();

        $this->assertEquals([4, 2, 95, 23.75, 5, 50], [$row->n, $row->customers, $row->total, $row->average, $row->least, $row->most]);
    }

    public function testEachCallIsANewExpression(): void {
        $func = $this->orders()->find()->func();
        $sum = $func->sum('total');
        $count = $func->count();
        $this->assertNotSame($sum, $count);
        $this->assertStringStartsWith('SUM(', $sum->getSql());
        $this->assertStringStartsWith('COUNT(', $count->getSql());
    }

    public function testGroupedWithHavingAndOrder(): void {
        $query = $this->orders()->find();
        $func = $query->func();
        $query->select(['Orders.customer_id', 'spent' => $func->sum('Orders.total')])
            ->groupBy('Orders.customer_id')
            ->having(fn(QueryExpression $exp) => $exp->gt($func->count(), 1))
            ->order($func->sum('Orders.total'), 'DESC');
        $this->assertEquals([45], $this->column($query, 'spent'));

        $query = $this->orders()->find();
        $func = $query->func();
        $query->select(['Orders.customer_id', 'spent' => $func->sum('Orders.total')])
            ->groupBy('Orders.customer_id')
            ->order($func->sum('Orders.total'), 'DESC');
        $this->assertEquals([50, 45], $this->column($query, 'spent'));
    }

    public function testAFunctionAsTheValueOfACondition(): void {
        $sub = $this->orders()->find();
        $sub->select(['average' => $sub->func()->avg('Orders.total')]);
        $query = $this->orders()->find()->where(['Orders.total >' => $sub])->order('Orders.id');
        $this->assertEquals([30, 50], $this->column($query, 'total'));

        $query = $this->customers()->find();
        $func = $query->func();
        $query->where(['Customers.name' => $func->concat($func->value('An'), $func->value('a'))]);
        $this->assertSame(['Ana'], $this->column($query, 'name'));
    }

    public function testAFunctionOnTheLeftWithItsValues(): void {
        $query = $this->customers()->find();
        $func = $query->func();
        $query->where(fn(QueryExpression $exp) => $exp->eq($func->coalesce('Customers.city', $func->value('none')), 'none'));
        $this->assertSame(['Bruno'], $this->column($query, 'name'));
    }

    public function testTextFunctions(): void {
        $query = $this->customers()->find();
        $func = $query->func();
        $row = $query->select([
            'label' => $func->concat('Customers.name', $func->value(' – '), $func->coalesce('Customers.city', $func->value('?'))),
            'low' => $func->lower('Customers.name'),
            'up' => $func->upper('Customers.name'),
            'size' => $func->length('Customers.city'),
        ])->where(['Customers.id' => 1])->first();

        $this->assertSame(['Ana – Porto', 'ana', 'ANA', 5], [$row->label, $row->low, $row->up, (int)$row->size]);
    }

    public function testNumberFunctions(): void {
        $query = $this->orders()->find();
        $func = $query->func();
        $row = $query->select([
            'rounded' => $func->round($func->avg('Orders.total'), 1),
            'distance' => $func->abs($func->call('MIN', [-7])),
            'top' => $func->greatest(3, 9, 4),
            'bottom' => $func->least(3, 9, 4),
        ])->first();

        $this->assertEquals([23.8, 7, 9, 3], [$row->rounded, $row->distance, $row->top, $row->bottom]);
    }

    public function testNow(): void {
        $query = $this->orders()->find();
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} /', (string)$query->select(['at' => $query->func()->now()])->first()->at);
    }

    public function testATextArgumentIsAColumnAndAValueIsBound(): void {
        $func = $this->orders()->find()->func();
        try {
            $func->coalesce('Customers.city', "x'); DROP TABLE orders; --");
            $this->fail('A text that is not a column was accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('value(', $e->getMessage());
        }

        $value = $func->value("x'); DROP TABLE orders; --");
        $this->assertSame('?', $value->getSql());
        $this->assertSame(["x'); DROP TABLE orders; --"], $value->getParams());

        $query = $this->customers()->find();
        $row = $query->select(['text' => $query->func()->coalesce('Customers.city', $query->func()->value("it's"))])->where(['Customers.id' => 2])->first();
        $this->assertSame("it's", $row->text);
    }

    public function testCallChecksTheName(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->orders()->find()->func()->call('SLEEP(1); --', []);
    }

    public function testOrderChecksTheDirection(): void {
        $query = $this->orders()->find();
        $this->expectException(InvalidArgumentException::class);
        $query->order($query->func()->sum('total'), 'DESC; DROP TABLE orders');
    }

    public function testAFunctionNeedsItsArguments(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->orders()->find()->func()->coalesce('total');
    }

    public function testCountDistinctNeedsAColumn(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->orders()->find()->func()->count('*', true);
    }

    public function testAnExpressionNestsWithItsValuesInOrder(): void {
        $func = $this->orders()->find()->func();
        $expression = $func->coalesce($func->value('a'), $func->concat($func->value('b'), 'Orders.status'), $func->value('c'));
        $this->assertInstanceOf(FunctionExpression::class, $expression);
        $this->assertSame(['a', 'b', 'c'], $expression->getParams());
    }
    /**
     * A connection to a server of a platform, without the server.
     *
     * @param \Doctrine\DBAL\Platforms\AbstractPlatform $platform Platform.
     * @return \Nata\Database\Connection
     */
    private function connectionTo(AbstractPlatform $platform): Connection {
        $doctrine = $this->createMock(DoctrineConnection::class);
        $doctrine->method('getDatabasePlatform')->willReturn($platform);
        $connection = $this->createMock(Connection::class);
        $connection->method('getDoctrineConnection')->willReturn($doctrine);
        return $connection;
    }

    public function testEachServerHasItsBuilder(): void {
        $this->assertInstanceOf(Sqlite::class, $this->orders()->find()->func());
        $this->assertInstanceOf(MySql::class, QueryFunction::create($this->connectionTo(new MySQL80Platform())));
        $this->assertSame(QueryFunction::class, get_class(QueryFunction::create($this->connectionTo(new PostgreSQLPlatform()))));
    }

    public function testTheSqlOfMySql(): void {
        $func = QueryFunction::create($this->connectionTo(new MySQL80Platform()));
        $this->assertSame('CHAR_LENGTH(`Customers`.`name`)', $func->length('Customers.name')->getSql());
        $this->assertSame('(CONCAT(`Customers`.`name`, ?))', $func->concat('Customers.name', $func->value('!'))->getSql());
        $this->assertSame('GREATEST(`a`, `b`)', $func->greatest('a', 'b')->getSql());
    }

    public function testTheSqlOfPostgreSql(): void {
        $func = QueryFunction::create($this->connectionTo(new PostgreSQLPlatform()));
        $this->assertSame('LENGTH("Customers"."name")', $func->length('Customers.name')->getSql());
        $this->assertSame('("a" || "b")', $func->concat('a', 'b')->getSql());
    }

    public function testTheSqlOfSqlite(): void {
        $func = $this->orders()->find()->func();
        $this->assertSame('("a" || "b")', $func->concat('a', 'b')->getSql());
        $this->assertSame('MAX("a", "b")', $func->greatest('a', 'b')->getSql());
    }

    public function testAnApplicationRegistersItsBuilder(): void {
        $builder = new class($this->connectionTo(new PostgreSQLPlatform())) extends QueryFunction {
            public function unaccent(mixed $argument): FunctionExpression {
                return $this->_make('UNACCENT(%s)', [$argument]);
            }
        };
        QueryFunction::register(PostgreSQLPlatform::class, get_class($builder));
        try {
            $func = QueryFunction::create($this->connectionTo(new PostgreSQLPlatform()));
            $this->assertSame('UNACCENT("name")', $func->unaccent('name')->getSql());
        } finally {
            QueryFunction::register(PostgreSQLPlatform::class, QueryFunction::class);
        }

        $this->expectException(InvalidArgumentException::class);
        QueryFunction::register(PostgreSQLPlatform::class, \stdClass::class);
    }
    public function testFunctionsTheDatabasePlatformWrites(): void {
        $query = $this->customers()->find();
        $func = $query->func();
        $row = $query->select([
            'trimmed' => $func->trim($func->value('  x  ')),
            'zeros' => $func->trim($func->value('007'), 'leading', $func->value('0')),
            'part' => $func->substring('Customers.name', 2, 2),
            'rest' => $func->substring('Customers.name', 2),
            'at' => $func->locate('Customers.city', $func->value('rt')),
            'missing' => $func->locate('Customers.city', $func->value('zz')),
            'remainder' => $func->mod(17, 5),
            'later' => $func->dateAdd($func->value('2026-12-19 10:00:00'), 3, 'days'),
            'earlier' => $func->dateAdd($func->value('2026-12-19 10:00:00'), -2, 'hours'),
            'days' => $func->dateDiff($func->value('2026-12-25'), $func->value('2026-12-19')),
        ])->where(['Customers.id' => 1])->first();

        $this->assertSame(['x', '7', 'na', 'na', 3, 0, 2], [$row->trimmed, $row->zeros, $row->part, $row->rest, (int)$row->at, (int)$row->missing, (int)$row->remainder]);
        $this->assertStringStartsWith('2026-12-22 10:00:00', (string)$row->later);
        $this->assertStringStartsWith('2026-12-19 08:00:00', (string)$row->earlier);
        $this->assertEquals(6, $row->days);
    }

    public function testAPlatformThatReordersTheArgumentsBindsTheValuesInItsOrder(): void {
        // MySQL writes LOCATE(substring, text): the values follow the SQL, not the call
        $func = QueryFunction::create($this->connectionTo(new MySQL80Platform()));
        $locate = $func->locate($func->value('text'), $func->value('sub'));
        $this->assertSame('LOCATE(?, ?)', $locate->getSql());
        $this->assertSame(['sub', 'text'], $locate->getParams());

        $sqlite = $this->orders()->find()->func()->locate($func->value('text'), $func->value('sub'));
        $this->assertSame(['text', 'sub'], $sqlite->getParams());
    }

    public function testUnknownTrimSidesAndDateUnitsAreRefused(): void {
        $func = $this->orders()->find()->func();
        try {
            $func->trim('a', 'middle');
            $this->fail('An unknown side was accepted');
        } catch (InvalidArgumentException $e) {
        }
        $this->expectException(InvalidArgumentException::class);
        $func->dateAdd('a', 1, 'fortnights');
    }
}
