<?php
function enviarCorreo($para, $asunto, $mensaje) {
    $headers = "From: bingo@tuplataforma.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    return mail($para, $asunto, $mensaje, $headers);
}
