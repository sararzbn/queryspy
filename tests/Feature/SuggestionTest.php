<?php

namespace QuerySpy\Tests\Feature;

use QuerySpy\Support\helpers;
use QuerySpy\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SuggestionTest extends TestCase
{
    #[Test]
    public function it_hides_only_the_chosen_suggestion_for_matching_sql()
    {
        config(['queryspy.suggestions.ignore' => ['limit' => ['*FROM orders*']]]);

        $orders = helpers::getSuggestionForQuery('SELECT * from orders');
        $this->assertStringNotContainsString('LIMIT', $orders);
        $this->assertStringContainsString('SELECT *', $orders);
        $this->assertStringContainsString('LIMIT', helpers::getSuggestionForQuery('SELECT * from users'));
    }

    #[Test]
    public function a_star_hides_a_rule_for_every_sql_statement()
    {
        config(['queryspy.suggestions.ignore' => ['limit' => ['*']]]);
        $this->assertSame('Suggestions hidden by configuration', helpers::getSuggestionForQuery('SELECT id FROM users WHERE active = 1'));
        $this->assertSame('No suggestions found', helpers::getSuggestionForQuery('SELECT id FROM users WHERE active = 1 LIMIT 10'));
    }

    #[Test]
    public function it_ignores_keywords_in_strings_and_comments()
    {
        $sql = "SELECT id FROM orders /* WHERE ignored LIMIT 2 */ WHERE note = 'order by'";
        $suggestion = helpers::getSuggestionForQuery($sql);
        $this->assertStringNotContainsString('ORDER BY', $suggestion);
        $this->assertStringContainsString('LIMIT', $suggestion);
        $this->assertStringNotContainsString('Consider adding a WHERE', $suggestion);
        $this->assertStringContainsString('Consider adding a WHERE', helpers::getSuggestionForQuery("SELECT id, 'WHERE' AS example FROM orders"));
    }

    #[Test]
    public function it_does_not_confuse_a_subquery_where_with_an_outer_where()
    {
        $sql = 'UPDATE orders SET status = (SELECT status FROM settings WHERE id = 1)';
        $this->assertStringContainsString('may affect every row', helpers::getSuggestionForQuery($sql));
    }

    #[Test]
    public function it_does_not_recommend_limit_for_single_row_aggregates()
    {
        foreach (['COUNT', 'SUM', 'AVG', 'MIN', 'MAX'] as $aggregate) {
            $this->assertStringNotContainsString('LIMIT', helpers::getSuggestionForQuery("SELECT $aggregate(amount) FROM orders"));
        }
    }

    #[Test]
    public function it_does_not_suggest_select_star_for_multiplication_or_literals()
    {
        foreach (["SELECT price * quantity FROM orders WHERE note = 'select *' LIMIT 10", 'SELECT COUNT(*) FROM orders'] as $sql) {
            $this->assertStringNotContainsString('Avoid SELECT *', helpers::getSuggestionForQuery($sql));
        }
    }

    #[Test]
    public function it_does_not_guess_at_unsupported_sql()
    {
        $this->assertSame('No suggestions found', helpers::getSuggestionForQuery('SELECT $$ WHERE LIMIT $$ FROM orders'));
    }

    #[Test]
    public function it_does_not_suggest_limit_for_a_count_query()
    {
        $suggestion = helpers::getSuggestionForQuery('SELECT COUNT(*) FROM users');

        $this->assertStringNotContainsString('LIMIT', $suggestion);
    }

    #[Test]
    public function it_still_suggests_limit_for_a_regular_query()
    {
        $suggestion = helpers::getSuggestionForQuery('SELECT id FROM users');

        $this->assertStringContainsString('LIMIT', $suggestion);
    }

    #[Test]
    public function it_does_not_suggest_limit_for_update_or_delete_queries()
    {
        foreach (['UPDATE orders SET status = ? WHERE id = ?', 'DELETE FROM orders WHERE id = ?'] as $sql) {
            $this->assertStringNotContainsString('LIMIT', helpers::getSuggestionForQuery($sql));
        }
    }

    #[Test]
    public function it_warns_when_update_or_delete_has_no_where_clause()
    {
        foreach (['UPDATE orders SET status = ?', 'DELETE FROM orders'] as $sql) {
            $this->assertStringContainsString('Add a WHERE clause if you intended to affect only specific rows.', helpers::getSuggestionForQuery($sql));
        }
    }

    #[Test]
    public function it_does_not_suggest_where_for_an_insert()
    {
        $this->assertStringNotContainsString('WHERE', helpers::getSuggestionForQuery('INSERT INTO orders (status) VALUES (?)'));
    }

    #[Test]
    public function it_still_suggests_where_for_a_select_without_one()
    {
        $this->assertStringContainsString('Consider adding a WHERE clause', helpers::getSuggestionForQuery('SELECT id FROM orders'));
    }

    #[Test]
    public function it_detects_common_slow_query_patterns()
    {
        $sql = 'SELECT * FROM posts JOIN categories ON posts.cat_id = categories.id JOIN users ON users.id = posts.user_id ORDER BY posts.created_at';

        $suggestion = helpers::getSuggestionForQuery($sql);

        $this->assertStringContainsString('Avoid SELECT *', $suggestion);
        $this->assertStringContainsString('Multiple JOINs detected', $suggestion);
        $this->assertStringContainsString('ORDER BY', $suggestion);
    }


    #[Test]
    public function it_reports_when_no_suggestions_are_found()
    {
        $sql = 'SELECT id, name FROM users WHERE active = true LIMIT 10';

        $suggestion = helpers::getSuggestionForQuery($sql);

        $this->assertEquals('No suggestions found', $suggestion);
    }
}
