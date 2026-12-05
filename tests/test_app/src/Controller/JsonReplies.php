<?php
namespace App\Controller;

use Nata\Controller\Controller;
use Nata\Http\Response;

/**
 * An action that returns its own Response, not the controller's.
 */
class JsonReplies extends Controller {

    public $autoRender = false;

    public function index() {
        return (new Response())->json(['ok' => true]);
    }
}
