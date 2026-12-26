<?php

arch()->preset()->php();

arch()->preset()->security();

// Modules keep their models, controllers and mail together, unlike Laravel's default folders.
arch()->preset()->laravel()->ignoring('App\Modules');
