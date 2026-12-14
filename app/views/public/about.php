<section class="page-banner page-banner-about">
    <div class="page-banner-pattern" aria-hidden="true"></div>
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('/') ?>">Home</a><span>/</span><span>About</span></nav>
        <div class="about-hero">
            <p class="eyebrow eyebrow-light">About the Locator</p>
            <h1>A local map for<br><em>local style.</em></h1>
            <p>Mati City Barbershop &amp; Salon Locator is a community directory built to make local barbershops and salons easier to find, compare and visit.</p>
        </div>
    </div>
</section>

<section class="section about-section">
    <div class="container about-grid">
        <article class="about-main">
            <h2>Why this exists</h2>
            <p>Mati City has a rich and growing barbershop and salon scene, but finding the right shop often depends on word of mouth. Prices are unclear, opening hours are scattered across social media, and visitors rarely know which barangay to search.</p>
            <p>The locator brings that information into one consistent, verified directory. Customers can search by service, compare fees, check capacity and operating hours, read real reviews, and get directions to the exact pinned location.</p>

            <h2>How verification works</h2>
            <div class="about-steps">
                <div class="about-step">
                    <span>01</span>
                    <div>
                        <h3>Owner application</h3>
                        <p>A shop owner registers an account and submits their business details, services, photographs and exact map location.</p>
                    </div>
                </div>
                <div class="about-step">
                    <span>02</span>
                    <div>
                        <h3>Administrator review</h3>
                        <p>A city administrator checks the owner account, shop information, contact details and pinned location for completeness.</p>
                    </div>
                </div>
                <div class="about-step">
                    <span>03</span>
                    <div>
                        <h3>Public listing</h3>
                        <p>Only approved owners with approved shops appear in the public directory and on the interactive map. Rejected listings stay private.</p>
                    </div>
                </div>
            </div>

            <h2>What you will — and won't — find here</h2>
            <div class="about-two-col">
                <div>
                    <h3 class="about-positive"><?= icon('check-circle') ?> Part of the system</h3>
                    <ul class="check-list">
                        <li>Verified shop directory and city map</li>
                        <li>Service menus with owner-set prices</li>
                        <li>Opening hours, chairs/stations and capacity</li>
                        <li>Photo galleries and customer reviews</li>
                        <li>Owner dashboards and administrator moderation</li>
                    </ul>
                </div>
                <div>
                    <h3 class="about-negative"><?= icon('info') ?> Deliberately excluded</h3>
                    <ul class="cross-list">
                        <li>Appointment booking or queue management</li>
                        <li>Online payment or payment monitoring</li>
                        <li>Delivery or e-commerce features</li>
                    </ul>
                    <p class="small-note">Mati City Barbershop &amp; Salon Locator is a discovery and information system. Contact the shop directly to confirm availability.</p>
                </div>
            </div>
        </article>

        <aside class="about-side">
            <div class="about-stat-card">
                <p class="eyebrow eyebrow-light">The directory today</p>
                <div class="about-stat"><strong><?= (int) $stats['shops'] ?></strong><span>Approved shops</span></div>
                <div class="about-stat"><strong><?= (int) $stats['categories'] ?></strong><span>Shop categories</span></div>
                <div class="about-stat"><strong><?= (int) $stats['reviews'] ?></strong><span>Published reviews</span></div>
                <div class="about-stat"><strong><?= e(number_format((float) $stats['rating'], 1)) ?></strong><span>Average rating</span></div>
            </div>

            <div class="about-side-card">
                <h3><?= icon('shield') ?> Data &amp; privacy</h3>
                <p>Passwords are hashed, dashboards are role-protected, and all form submissions are validated. Uploaded photos are checked as real images before being saved.</p>
                <p>Customer reviews are public under the name on the reviewer's account. Shop contact details are intentionally public so customers can reach the business.</p>
            </div>

            <div class="about-side-card">
                <h3><?= icon('map-pin') ?> Map credits</h3>
                <p>Maps use Leaflet and OpenStreetMap contributors. Location search uses the OpenStreetMap Nominatim service. Please respect their usage policies.</p>
            </div>

            <div class="about-cta">
                <h3>Own a local shop?</h3>
                <p>Put your business in front of Mati customers.</p>
                <a class="btn btn-primary btn-block" href="<?= url('/list-your-shop') ?>">List your shop <?= icon('arrow-right') ?></a>
            </div>
        </aside>
    </div>
</section>
