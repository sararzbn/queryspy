<?php

namespace QuerySpy\Tests\Feature;

use QuerySpy\Support\helpers;
use QuerySpy\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SuggestionTest extends TestCase
{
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
    public function it_detects_common_slow_query_patterns()
    {
        $sql = 'SELECT * FROM posts JOIN categories ON posts.cat_id = categories.id JOIN users ON users.id = posts.user_id ORDER BY posts.created_at';

        $suggestion = helpers::getSuggestionForQuery($sql);

        $this->assertStringContainsString('Avoid SELECT *', $suggestion);
        $this->assertStringContainsString('Multiple JOINs detected', $suggestion);
        $this->assertStringContainsString('ORDER BY', $suggestion);
    }


    #[Test]
    public function it_returns_positive_message_for_optimized_queries()
    {
        $sql = 'SELECT id, name FROM users WHERE active = true LIMIT 10';

        $suggestion = helpers::getSuggestionForQuery($sql);

        $this->assertEquals('✅ Looks fine', $suggestion);
    }
}
