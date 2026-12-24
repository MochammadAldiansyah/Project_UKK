@extends('errors.layout', [
    'kode' => '502',
    'judul' => 'Bad Gateway',
    'pesan' => 'Server menerima respons tidak valid dari server lain.',
    'aksi' => 'refresh',
])
