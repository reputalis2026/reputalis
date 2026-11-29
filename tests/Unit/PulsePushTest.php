<?php

namespace Tests\Unit;

use App\Support\Pulse\PulsePush;
use PHPUnit\Framework\TestCase;

class PulsePushTest extends TestCase
{
    public function test_push_url_stays_inside_the_app(): void
    {
        $this->assertSame('/pulse/CLIEN000018/alertas', PulsePush::appPath('/pulse/CLIEN000018/alertas'));
        $this->assertSame('/pulse/CLIEN000018/notificaciones', PulsePush::appPath('/pulse/CLIEN000018/notificaciones'));
        $this->assertSame('/pulse', PulsePush::appPath('/pulse/salir'));
        $this->assertSame('/pulse', PulsePush::appPath('/admin'));
        $this->assertSame('/pulse', PulsePush::appPath('https://otro.example/pulse'));
    }

    public function test_only_new_notes_are_sent_and_capped(): void
    {
        $after = [
            ['id' => 'nueva-1', 'text' => 'Una'],
            ['id' => 'vieja', 'text' => 'Dos'],
            ['id' => 'nueva-2', 'text' => 'Tres'],
            ['id' => 'nueva-3', 'text' => 'Cuatro'],
            ['id' => 'nueva-4', 'text' => 'Cinco'],
        ];

        $fresh = PulsePush::freshItems($after, [['id' => 'vieja']]);

        $this->assertSame(['nueva-1', 'nueva-2', 'nueva-3'], array_column($fresh, 'id'));
    }
}
