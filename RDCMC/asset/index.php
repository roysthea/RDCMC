<?php
// Cegah pengunjung melihat daftar isi folder assets/
http_response_code(403);
exit('Akses ditolak.');
