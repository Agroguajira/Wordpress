<?php
// AcuiSuite: panel para super usuarios y administradores; el asesor de ventas solo ve los chats
require __DIR__ . '/../api/acceso.php';
acuisuite_pagina(__DIR__ . '/app.html', 'panel/', ['super', 'admin', 'ventas']);
