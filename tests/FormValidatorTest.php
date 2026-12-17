<?php

declare(strict_types=1);

namespace Tests;

use App\Services\FormValidator;
use PHPUnit\Framework\TestCase;

final class FormValidatorTest extends TestCase
{
    private FormValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new FormValidator();
    }

    public function testValidSubmission(): void
    {
        $fields = [
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
        ];

        $result = $this->validator->validate($fields, [
            'email' => 'sam@example.com',
            'name' => 'Sam',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame('sam@example.com', $result['data']['email']);
        $this->assertSame('Sam', $result['data']['name']);
    }

    public function testRejectsInvalidEmailAndMissingRequired(): void
    {
        $fields = [
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'topic', 'label' => 'Topic', 'type' => 'select', 'required' => true, 'options' => ['A', 'B']],
        ];

        $result = $this->validator->validate($fields, [
            'email' => 'not-an-email',
            'topic' => 'Z',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertArrayHasKey('email', $result['errors']);
        $this->assertArrayHasKey('topic', $result['errors']);
    }

    public function testParseFieldDefinitions(): void
    {
        $fields = $this->validator->parseFieldDefinitions([
            'field_label' => ['Full name', 'Favorite color'],
            'field_type' => ['text', 'select'],
            'field_required' => [0 => '1'],
            'field_options' => ['', 'Red, Blue, Green'],
        ]);

        $this->assertCount(2, $fields);
        $this->assertSame('full_name', $fields[0]['name']);
        $this->assertTrue($fields[0]['required']);
        $this->assertSame(['Red', 'Blue', 'Green'], $fields[1]['options']);
    }
}
