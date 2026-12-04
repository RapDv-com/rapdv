<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Hidden page ID. The client runs the page logic registered with the same ID in client/App.js.
 *
 * Required: $id (e.g. "login")
 *
 * @var \RapDv\View\View $this
 */
?>
<div id="pageId" hidden><?= $this->e($id) ?></div>
