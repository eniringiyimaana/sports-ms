<?php
function money($amt){return 'UGX '.number_format($amt);}
function redirect($url){header("Location: $url");exit;}
?>