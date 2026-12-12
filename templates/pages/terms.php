<?php
/*
 * Booking terms and supplier information. The Electronic Transactions Act, 2008 (Act 772)
 * expects an online supplier to identify itself (name, legal status, address, contact details,
 * registration number) and make its terms available. Have these terms reviewed by a lawyer
 * before launch (see docs/COMPLIANCE.md).
 */
$title = 'Terms of service';
$description = 'Booking terms, cancellations, your rights and responsibilities, late jobs, quotes, warranty and company information for CareKar Auto Service, Accra.';
$heading = 'Terms of service';
$eyebrow = 'The small print, in plain language';
$intro = 'How bookings, quotes, cancellations and warranties work at our workshop, and what you and we are each responsible for.';
require __DIR__ . '/../partials/page-head.php';
$biz = $site['business'];
$legal = $site['legal'];
$addr = $biz['address'];
?>
<section class="section">
    <div class="container narrow prose">
        <p class="hint">Last updated <?= e(fmt_date($legal['terms_updated'], 'j F Y')) ?></p>

        <h2 id="company">Who we are</h2>
        <ul>
            <li><strong><?= e($legal['entity']) ?></strong>, <?= e($legal['legal_status']) ?>, trading as <?= e($biz['name']) ?></li>
            <?php if ($legal['registration_number'] !== ''): ?><li>Registration number: <?= e($legal['registration_number']) ?></li><?php endif; ?>
            <?php if ($legal['tin'] !== ''): ?><li>Taxpayer Identification Number (TIN): <?= e($legal['tin']) ?></li><?php endif; ?>
            <li>Address: <?= e($addr['street']) ?>, <?= e($addr['city']) ?>, <?= e($addr['region']) ?>, <?= e($addr['country']) ?></li>
            <li>Phone / WhatsApp: <?= e($biz['phone']) ?> · Email: <a href="mailto:<?= e($biz['email']) ?>"><?= e($biz['email']) ?></a></li>
            <li>Opening hours: <?= e(hours_summary($site['hours'], ', ')) ?>. Closed on Sundays and public holidays.</li>
        </ul>

        <h2 id="bookings">Booking a service</h2>
        <ul>
            <li>An online booking is a request for a time slot. It is confirmed when we confirm it by email or phone, usually within two working hours.</li>
            <li>You choose the date and time, and we don’t change them. If we can’t keep your slot, for example when the Government declares a public holiday, we cancel the booking, tell you why, and you can choose another time.</li>
            <li>No payment is taken online. You pay when you collect your car, by Mobile Money, card or cash.</li>
        </ul>

        <h2 id="rights">Your rights</h2>
        <ul>
            <li>To be told the price in a written quote, and to approve it, before we do the work.</li>
            <li>To be told why, if we cancel your booking.</li>
            <li>To be told why, if your job goes over its usual time, and to question that reason (see <a href="#delays">If your job is late</a>).</li>
            <li>To see, correct and delete your personal data (see our <a href="/privacy#rights">privacy notice</a>).</li>
        </ul>

        <h2 id="responsibilities">Your responsibilities</h2>
        <ul>
            <li><strong>Choose the service that matches the problem.</strong> What you write about the car and the service you choose must be about the same thing. For example, don’t book an oil change and describe a brake fault: each service has its own time, parts and technician.
                The booking form stops you when they clearly don’t match. If a booking that doesn’t match still reaches us, <strong>we will cancel it</strong> and tell you why, and you can book the right service. Not sure what is wrong? Choose Computer Diagnostics.</li>
            <li>Give correct contact, car and number-plate details, and tell us about anything that affects safety or the repair, such as earlier accidents or repairs.</li>
            <li>Only book a car that you own or have the owner’s permission to bring in.</li>
            <li>Bring the car at the time you chose. If you can’t, cancel in good time so that someone else can use the slot.</li>
            <li>Answer our calls or messages about quotes. Waiting for your approval is not counted as a delay on our side.</li>
            <li>Pay the agreed price when you collect the car, and collect it promptly once we tell you it is ready.</li>
            <li>Treat our staff with respect, as they must treat you.</li>
        </ul>

        <h2 id="quotes">Inspections, quotes and extra work</h2>
        <ul>
            <li>When you drop your car off we inspect it and give you a written quote for the work.</li>
            <li>We never carry out work beyond your booking without your approval of the quote. If we find something else, we call or message you first.</li>
            <li>Service times on the website are typical times. We confirm a ready time when you drop off.</li>
        </ul>

        <h2 id="delays">If your job is late</h2>
        <ul>
            <li>Each service on our <a href="/services">services page</a> shows its usual time. We count it in opening hours, from when the technician starts (or from your booked time if nobody has started). Services marked “quoted after inspection” have no usual time: the quote gives it.</li>
            <li>If we go over that time, the technician working on your car must give you a reason. If no technician has been assigned, the workshop’s management must. We email you the reason and show it in your account.</li>
            <li>If we give no reason, or you don’t find it convincing, you can question it from <em>My garage</em> in your account, or by phone or email. We must answer you, and you can accept or reject the answer.</li>
            <li>If you reject our answer, you can take the matter further: ask for mediation under the Alternative Dispute Resolution Act, 2010 (Act 798), or take legal action in the courts of Ghana. You don’t need our permission, and you don’t have to use our process first.</li>
        </ul>

        <h2 id="cancellations">Changes and cancellations</h2>
        <ul>
            <li>With an account, you can cancel a booking online until the day before it. Otherwise call or WhatsApp us, quoting your booking reference.</li>
            <li>There is no charge for cancelling a booking before the work starts.</li>
            <li>If we cancel your booking, we always email you the reason, and it stays in your account history.</li>
        </ul>

        <h2 id="warranty">Parts, warranty and your car</h2>
        <ul>
            <li>We fit genuine or OEM-equivalent parts and tell you which before we start. Parts and labour carry a 12-month warranty, unless the quote says otherwise.</li>
            <li>Please remove valuables from your car before you leave it with us.</li>
        </ul>

        <h2 id="website">Using this website</h2>
        <ul>
            <li>Keep your account password private. Tell us straight away if you think someone else has used your account.</li>
            <li>Don’t misuse the website, for example by trying to access other people’s data or overload it. We report attacks to the Cyber Security Authority.</li>
            <li>Our <a href="/privacy">privacy notice</a> explains how we use your personal data.</li>
        </ul>

        <h2 id="complaints">Complaints and governing law</h2>
        <p>If something isn’t right, please tell us first, in person, by phone or at <a href="mailto:<?= e($biz['email']) ?>"><?= e($biz['email']) ?></a>, and we will do our best to put it right.
            These terms are governed by the laws of the Republic of Ghana, and the courts of Ghana deal with any dispute. Nothing in these terms affects your rights as a consumer under Ghanaian law.</p>
    </div>
</section>
