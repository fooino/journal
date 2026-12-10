<?php

declare(strict_types=1);

test('the login page carries the Taursa brand and slogan', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Taursa')
        ->assertSee('If you fail to plan, you plan to fail')
        ->assertSee('/logo/taursa-lockup.png')
        ->assertSee('/favicon.ico')
        ->assertDontSee('Journal');
});
