<?php

$messageWhatsApp = "Bonjour GlowCare Beauty 👋\n\n"
    . "Je souhaite avoir des informations concernant vos produits et services.\n\n"
    . "Merci 😊";

$lienWhatsApp = "https://wa.me/221783369605?text="
    . urlencode($messageWhatsApp);

?>

<a
    href="<?= htmlspecialchars($lienWhatsApp) ?>"
    class="whatsapp-float"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Contacter GlowCare Beauty sur WhatsApp"
>

    <img
        src="https://cdn-icons-png.flaticon.com/512/733/733585.png"
        alt="WhatsApp"
    >

    <span>WhatsApp us</span>

</a>