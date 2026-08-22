<?php
/*
|--------------------------------------------------------------------------
| MILAGROSO YOUTH - DYNAMIC FOOTER
|--------------------------------------------------------------------------
| Footer information is loaded from the system_settings table.
|--------------------------------------------------------------------------
*/

// Load system settings only if they have not already been loaded
if (!isset($systemSettings)) {

    $settingsFile = __DIR__ . '/src/system_settings.php';

    if (file_exists($settingsFile)) {
        require_once $settingsFile;
    } else {
        $systemSettings = [];
    }
}


/*
|--------------------------------------------------------------------------
| SAFE DEFAULT VALUES
|--------------------------------------------------------------------------
| These prevent errors if a database field is empty.
|--------------------------------------------------------------------------
*/

$systemShortName = !empty($systemSettings['system_short_name'])
    ? $systemSettings['system_short_name']
    : 'Milagroso Youth';


$footerDescription = !empty($systemSettings['footer_description'])
    ? $systemSettings['footer_description']
    : 'Empowering the youth of Barangay Milagroso through community events and active participation.';


$facebookUrl = !empty($systemSettings['facebook_page_url'])
    ? $systemSettings['facebook_page_url']
    : '';


$instagramUrl = !empty($systemSettings['instagram_url'])
    ? $systemSettings['instagram_url']
    : '';


$twitterUrl = !empty($systemSettings['twitter_url'])
    ? $systemSettings['twitter_url']
    : '';


$footerAddress = !empty($systemSettings['footer_address'])
    ? $systemSettings['footer_address']
    : 'Barangay Milagroso, PH';


$footerEmail = !empty($systemSettings['footer_email'])
    ? $systemSettings['footer_email']
    : 'contact@milagrosoyouth.ph';


$footerContact = !empty($systemSettings['footer_contact'])
    ? $systemSettings['footer_contact']
    : '';


$footerCopyright = !empty($systemSettings['footer_copyright'])
    ? $systemSettings['footer_copyright']
    : '© ' . date('Y') . ' Milagroso Youth. All rights reserved.';
?>


<footer class="main-footer" id="contact-footer">

    <div class="footer-container">


        <!-- =========================================
             BRAND
        ========================================== -->

        <div class="footer-brand">

            <h3>
                <?= htmlspecialchars($systemShortName) ?>
            </h3>

            <p>
                <?= htmlspecialchars($footerDescription) ?>
            </p>


            <!-- SOCIAL MEDIA -->

            <div class="social-links">


                <!-- FACEBOOK -->

                <?php if (!empty($facebookUrl)): ?>

                    <a
                        href="<?= htmlspecialchars($facebookUrl) ?>"
                        class="social-btn"
                        aria-label="Facebook"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <i class="fa-brands fa-facebook-f"></i>
                    </a>

                <?php endif; ?>



                <!-- INSTAGRAM -->

                <?php if (!empty($instagramUrl)): ?>

                    <a
                        href="<?= htmlspecialchars($instagramUrl) ?>"
                        class="social-btn"
                        aria-label="Instagram"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <i class="fa-brands fa-instagram"></i>
                    </a>

                <?php endif; ?>



                <!-- TWITTER -->

                <?php if (!empty($twitterUrl)): ?>

                    <a
                        href="<?= htmlspecialchars($twitterUrl) ?>"
                        class="social-btn"
                        aria-label="Twitter"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <i class="fa-brands fa-twitter"></i>
                    </a>

                <?php endif; ?>


            </div>

        </div>



        <!-- =========================================
             QUICK LINKS
        ========================================== -->

        <div class="footer-links">

            <h4>Quick Links</h4>

            <ul>

                <li>
                    <a href="#home">
                        Home
                    </a>
                </li>

                <li>
                    <a href="#events">
                        Events
                    </a>
                </li>

                <li>
                    <a href="#about">
                        About
                    </a>
                </li>

                <li>
                    <a href="#contact-footer">
                        Contact
                    </a>
                </li>

                <li>
                    <a href="terms.php">
                        Terms & Conditions
                    </a>
                </li>

            </ul>

        </div>



        <!-- =========================================
             CONTACT INFORMATION
        ========================================== -->

        <div class="footer-contact">

            <h4>Contact Us</h4>


            <!-- ADDRESS -->

            <?php if (!empty($footerAddress)): ?>

                <p>
                    <i class="fa-solid fa-location-dot"></i>

                    <?= htmlspecialchars($footerAddress) ?>
                </p>

            <?php endif; ?>



            <!-- EMAIL -->

            <?php if (!empty($footerEmail)): ?>

                <p>

                    <i class="fa-solid fa-envelope"></i>

                    <a href="mailto:<?= htmlspecialchars($footerEmail) ?>">

                        <?= htmlspecialchars($footerEmail) ?>

                    </a>

                </p>

            <?php endif; ?>



            <!-- CONTACT NUMBER -->

            <?php if (!empty($footerContact)): ?>

                <p>

                    <i class="fa-solid fa-phone"></i>

                    <?= htmlspecialchars($footerContact) ?>

                </p>

            <?php endif; ?>


        </div>

    </div>



    <!-- =========================================
         FOOTER BOTTOM
    ========================================== -->

    <div class="footer-bottom">

        <p>
            <?= htmlspecialchars($footerCopyright) ?>
        </p>

    </div>

</footer>