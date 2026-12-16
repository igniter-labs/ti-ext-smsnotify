<?php

declare(strict_types=1);

namespace IgniterLabs\SmsNotify\Tests\Http\Controllers;

use Exception;
use Igniter\System\Classes\MailManager;
use IgniterLabs\SmsNotify\Classes\Manager;
use IgniterLabs\SmsNotify\Models\Template;

it('loads templates page', function(): void {
    actingAsSuperUser()
        ->get(route('igniterlabs.smsnotify.templates'))
        ->assertOk();
});

it('loads edit template page', function(): void {
    $template = Template::create([
        'code' => 'test_template',
        'name' => 'Test Template',
        'content' => 'Test Template Description',
        'is_custom' => true,
    ]);

    actingAsSuperUser()
        ->get(route('igniterlabs.smsnotify.templates', ['slug' => 'edit/'.$template->getKey()]))
        ->assertOk();
});

it('loads template preview page', function(): void {
    $template = Template::create([
        'code' => 'test_template',
        'name' => 'Test Template',
        'content' => 'Test Template Description',
        'is_custom' => true,
    ]);

    actingAsSuperUser()
        ->get(route('igniterlabs.smsnotify.templates', ['slug' => 'preview/'.$template->getKey()]))
        ->assertOk();
});

it('updates template', function(): void {
    $template = Template::create([
        'code' => 'test_template',
        'name' => 'Test Template',
        'content' => 'Template content',
        'is_custom' => true,
    ]);

    actingAsSuperUser()
        ->post(route('igniterlabs.smsnotify.templates', ['slug' => 'edit/'.$template->getKey()]), [
            'Template' => [
                'code' => 'test_template',
                'name' => 'Test Template Updated',
                'content' => 'Template content updated',
            ],
        ], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onSave',
        ]);

    expect(Template::where('name', 'Test Template Updated')->exists())->toBeTrue();
});

it('sends test template', function(): void {
    Template::flushEventListeners();
    $template = Template::create([
        'code' => 'test_template',
        'name' => 'Test Template',
        'content' => 'Test Template Description',
        'is_custom' => true,
    ]);
    app()->instance(Manager::class, $manager = mock(Manager::class));
    $manager->shouldReceive('notify')->once()->andReturnNull();

    actingAsSuperUser()
        ->post(route('igniterlabs.smsnotify.templates', ['slug' => 'edit/'.$template->getKey()]), [], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onTestTemplate',
        ]);
});

it('renders the test message with sample data', function(): void {
    Template::flushEventListeners();
    $template = Template::create([
        'code' => 'test_template',
        'name' => 'Test Template',
        'content' => 'Hello {first_name}, from {location_name}',
        'is_custom' => true,
    ]);
    $sample = resolve(MailManager::class)->sampleData('test_template');
    app()->instance(Manager::class, $manager = mock(Manager::class)->makePartial());
    $manager->shouldReceive('notify')->once()->withArgs(function($code, $to, $data) use (&$sent, $manager): bool {
        $sent = $manager->renderTemplate(Template::findOrMakeTemplate($code), $data);

        return true;
    });

    actingAsSuperUser()
        ->post(route('igniterlabs.smsnotify.templates', ['slug' => 'edit/'.$template->getKey()]), [], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onTestTemplate',
        ]);

    expect($sent)->toBe(sprintf('Hello %s, from %s', $sample['first_name'], $sample['location_name']))
        ->and($sent)->not->toContain('{');
});

it('throws exception when sending test template fails', function(): void {
    Template::flushEventListeners();
    $template = Template::create([
        'code' => 'test_template',
        'name' => 'Test Template',
        'content' => 'Test Template Description',
        'is_custom' => true,
    ]);
    app()->instance(Manager::class, $manager = mock(Manager::class));
    $manager->shouldReceive('notify')->once()->andThrow(new Exception('Test exception'));

    actingAsSuperUser()
        ->post(route('igniterlabs.smsnotify.templates', ['slug' => 'edit/'.$template->getKey()]), [], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onTestTemplate',
        ])
        ->assertSee('Test exception');
});
