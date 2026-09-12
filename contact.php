<?php
require_once 'includes/header.php';
?>

<main class="contact-page">

    <section class="contact-hero">
        <div class="contact-hero-content">

            <span class="contact-small-title">
                GLOWCARE BEAUTY
            </span>

            <h1>
                Parlons de votre beauté
            </h1>

            <p>
                Une question sur un produit, une commande ou besoin d'un conseil ?
                Notre équipe est là pour vous accompagner.
            </p>

        </div>
    </section>


    <section class="contact-info-section">

        <div class="contact-section-title">

            <span>
                NOUS CONTACTER
            </span>

            <h2>
                Nous sommes à votre écoute
            </h2>

            <p>
                N'hésitez pas à nous contacter. Nous serons ravis de répondre
                à toutes vos questions.
            </p>

        </div>


        <div class="contact-info-grid">

            <div class="contact-info-card">

                <div class="contact-icon">
                    ☎
                </div>

                <div>

                    <h3>
                        Téléphone
                    </h3>

                    <p>
                        +221 77 336 96 05
                    </p>

                    <span>
                        Du lundi au samedi
                    </span>

                </div>

            </div>


            <div class="contact-info-card">

                <div class="contact-icon">
                    ✉
                </div>

                <div>

                    <h3>
                        Email
                    </h3>

                    <p>
                        glowcarebeauty5@gmail.com
                    </p>

                    <span>
                        Réponse sous 24h
                    </span>

                </div>

            </div>


            <div class="contact-info-card">

                <div class="contact-icon">
                    ⌖
                </div>

                <div>

                    <h3>
                        Notre adresse
                    </h3>

                    <p>
                        Dakar, Sénégal
                    </p>

                    <span>
                        Venez nous rendre visite
                    </span>

                </div>

            </div>

        </div>

    </section>


    <section class="contact-main-section">

        <div class="contact-form-container">

            <div class="contact-form-heading">

                <span>
                    ÉCRIVEZ-NOUS
                </span>

                <h2>
                    Envoyez-nous un message
                </h2>

                <p>
                    Remplissez le formulaire ci-dessous et notre équipe
                    vous répondra dans les meilleurs délais.
                </p>

            </div>


            <form
                id="contactForm"
                action="https://formspree.io/f/mnpqrrdw"
                method="POST"
                class="contact-form"
            >

                <div class="contact-form-row">

                    <div class="form-group">

                        <label for="nom">
                            Nom complet
                        </label>

                        <input
                            type="text"
                            id="nom"
                            name="nom"
                            placeholder="Votre nom"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="email">
                            Adresse email
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="votre@email.com"
                            required
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label for="sujet">
                        Sujet
                    </label>

                    <input
                        type="text"
                        id="sujet"
                        name="sujet"
                        placeholder="Comment pouvons-nous vous aider ?"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="message">
                        Votre message
                    </label>

                    <textarea
                        id="message"
                        name="message"
                        rows="7"
                        placeholder="Écrivez votre message ici..."
                        required
                    ></textarea>

                </div>


                <input
                    type="hidden"
                    name="_subject"
                    value="Nouveau message - GlowCare Beauty"
                >


                <button
                    type="submit"
                    class="contact-submit"
                    id="contactSubmit"
                >
                    Envoyer le message
                    <span>→</span>
                </button>


                <div
                    id="contactSuccess"
                    style="display:none; margin-top:20px; padding:16px 20px; border-radius:12px; background:#e8f7ee; color:#237a45; border:1px solid #bce5cb; font-size:14px; font-weight:600;"
                >
                    ✓ Votre message a été envoyé avec succès !
                </div>


                <div
                    id="contactError"
                    style="display:none; margin-top:20px; padding:16px 20px; border-radius:12px; background:#fff0f0; color:#a33a3a; border:1px solid #f0c5c5; font-size:14px; font-weight:600;"
                >
                    Une erreur est survenue. Veuillez réessayer.
                </div>

            </form>

        </div>


        <div class="contact-side">

            <div class="contact-side-box">

                <span>
                    GLOWCARE BEAUTY
                </span>

                <h2>
                    Votre beauté,
                    <br>
                    notre passion.
                </h2>

                <p>
                    Découvrez notre sélection de produits dédiés aux soins,
                    à la beauté et au bien-être.
                </p>

                <div class="contact-side-line"></div>

                <p class="contact-side-small">
                    ✦ Des produits soigneusement sélectionnés
                </p>

                <p class="contact-side-small">
                    ✦ Une expérience beauté unique
                </p>

                <p class="contact-side-small">
                    ✦ Une équipe à votre écoute
                </p>

            </div>

        </div>

    </section>


    <section class="location-section">

        <div class="location-heading">

            <span>
                NOUS TROUVER
            </span>

            <h2>
                Notre localisation
            </h2>

            <p>
                Retrouvez-nous facilement à Dakar.
            </p>

        </div>


        <div class="location-container">

            <div class="location-map">

                <iframe
                    src="https://www.google.com/maps?q=Dakar%2C%20S%C3%A9n%C3%A9gal&output=embed"
                    width="100%"
                    height="450"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>

            </div>


            <div class="location-card">

                <span class="location-label">
                    GLOWCARE BEAUTY
                </span>

                <h3>
                    Venez nous rencontrer
                </h3>

                <p>
                    Nous sommes heureux de vous accueillir et de vous
                    accompagner dans le choix des produits adaptés à vos besoins.
                </p>


                <div class="location-detail">

                    <strong>
                        ⌖ Adresse
                    </strong>

                    <span>
                        Dakar, Sénégal
                    </span>

                </div>


                <div class="location-detail">

                    <strong>
                        ☎ Téléphone
                    </strong>

                    <span>
                        +221 77 336 96 05
                    </span>

                </div>


                <div class="location-detail">

                    <strong>
                        ◷ Horaires
                    </strong>

                    <span>
                        Lundi – Samedi : 09h00 – 19h00
                    </span>

                </div>

            </div>

        </div>

    </section>

</main>


<script>

const contactForm = document.getElementById('contactForm');

const contactSuccess = document.getElementById('contactSuccess');

const contactError = document.getElementById('contactError');

const contactSubmit = document.getElementById('contactSubmit');


contactForm.addEventListener('submit', async function(event) {

    event.preventDefault();

    contactSuccess.style.display = 'none';

    contactError.style.display = 'none';

    contactSubmit.disabled = true;

    contactSubmit.innerHTML = 'Envoi en cours...';


    const formData = new FormData(contactForm);


    try {

        const response = await fetch(contactForm.action, {

            method: 'POST',

            body: formData,

            headers: {
                'Accept': 'application/json'
            }

        });


        if (response.ok) {

            contactForm.reset();

            contactSuccess.style.display = 'block';

            contactSubmit.disabled = false;

            contactSubmit.innerHTML = 'Envoyer le message <span>→</span>';

        } else {

            contactError.style.display = 'block';

            contactSubmit.disabled = false;

            contactSubmit.innerHTML = 'Envoyer le message <span>→</span>';

        }

    } catch (error) {

        contactError.style.display = 'block';

        contactSubmit.disabled = false;

        contactSubmit.innerHTML = 'Envoyer le message <span>→</span>';

    }

});

</script>


<?php
require_once 'includes/footer.php';
?>