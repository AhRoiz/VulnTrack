@include('errors.layout', [
    'code' => 404,
    'title' => 'Tidak Ditemukan',
    'message' => $exception->getMessage() ?: 'Halaman atau sumber daya yang Anda cari tidak ditemukan.',
])
