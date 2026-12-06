<?php

test('halaman /halo menampilkan teks Halo, bro', function () {
    $response = $this->get('/halo');

    $response->assertOk();
    $response->assertSee('Halo, bro');
});
