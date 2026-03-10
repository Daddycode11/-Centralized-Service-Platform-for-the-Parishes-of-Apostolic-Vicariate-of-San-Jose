<?php
function generateQR($data){
    // For now just return a placeholder string
    // Later you can integrate PHP QRCode library
    return "QR_CODE_FOR_" . md5($data);
}
?>
