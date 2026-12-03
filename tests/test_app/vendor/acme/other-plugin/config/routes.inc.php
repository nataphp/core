<?php
// Routes of a discovered plugin with "routes": true: registered on every host.
\Nata\Routing\Router::connect('/other', ['plugin' => 'OtherPlugin', 'controller' => 'items', 'action' => 'index']);
