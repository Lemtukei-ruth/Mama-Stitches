@extends('layouts.public')

@section('title', 'About Us — Mama Stitches')

@section('content')
    {{-- Hero Banner --}}
    <section class="ms-hero py-5">
        <div class="container py-3 text-center">
            <div class="ms-hero-card mx-auto" style="max-width: 720px;">
                <h1 class="h2 fw-semibold mb-2">About Us</h1>
                <p class="small opacity-90 mb-3">
                    Mama Stitches is a women-led organization on a mission to empower women from underrepresented pastoralist communities of Kenya.
                </p>
                <a href="{{ route('public.our-impact') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Our Impact &raquo;</a>
            </div>
        </div>
    </section>

    {{-- Section 1: Reclaiming Heritage, Rewriting Futures — Who We Are --}}
    <section class="py-5">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 small">
                    <h2 class="h3 fw-bold mb-1">Reclaiming Heritage, Rewriting Futures</h2>
                    <div class="fw-semibold text-ms-terracotta mb-3">Who We Are</div>
                    <p>Mama Stitches is a women-led organization dedicated to empowering women from Kenya’s underrepresented pastoralist communities including the Pokot, Samburu, Maasai, and Turkana.</p>
                    <p>We transform generational leisure skills such as crocheting and beadwork into sustainable, income-generating opportunities, helping women break free from the cycle of poverty.</p>
                    <p>We believe that every woman in these communities carries a deep well of passion and creativity.</p>
                    <p>Our purpose is to provide the platform she needs to unleash it. We bridge the gap between HER and global market as we echo out her voice to the right audience.</p>
                    <p>Our name honors the mothers, the caregivers, and the unsung heroes declaring that the hands which have always served others can now build a future of their own.</p>
                    <a href="{{ route('public.home') }}#donate" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold mt-2">Support Our Work &raquo;</a>
                </div>
                <div class="col-lg-6">
                    <img src="{{ asset('images/about-who-we-are.jpg') }}" alt="Reclaiming Heritage, Rewriting Futures — Mama Stitches" class="img-fluid rounded-1 shadow-sm w-100 object-fit-cover" style="height: 520px; object-position: top;">
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: What Makes Us Who We Are — Mission & Vision --}}
    <section class="ms-hero py-5">
        <div class="container">
            <div class="ms-hero-card mx-auto text-center" style="max-width: 960px;">
                <h2 class="h4 fw-bold mb-4">What Makes Us Who We Are</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <h3 class="h6 fw-bold mb-2">Mission</h3>
                            <p class="small opacity-90 mb-0">
                                Our mission is to dismantle the systemic oppression of women by transforming time-honored, traditional skills into powerful tools for socioeconomic independence. We empower women by teaching them sustainable crafts like crocheting and beading, providing them with the resources and platform to turn their heritage into a viable source of income.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <h3 class="h6 fw-bold mb-2">Vision</h3>
                            <p class="small opacity-90 mb-0">
                                We envision a future where women are no longer confined by limiting traditions but are free to embrace their full potential. We see a future where a woman's creativity is her currency, her hands are her tools of liberation, and her story is one of strength, independence, and hope. Join us in stitching a new legacy for the women of the Pokot community and beyond.
                            </p>
                        </div>
                    </div>
                </div>
                <a href="{{ route('public.home') }}#donate" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Join Community</a>
            </div>
        </div>
    </section>

    {{-- Section 3: The Challenge We Address --}}
    <section class="py-5 border-bottom">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 small">
                    <h2 class="h4 fw-bold mb-3">The Challenge We Address</h2>
                    <p>In many pastoralist communities, deep-rooted patriarchal norms have labeled women as caregivers and denied them the chance to pursue their dreams while doing so. For generations, this has created an unending loop of dependence.</p>
                    <p>Over 80% of women between the ages of 25 and 50 were denied an education, forced into early marriages, and subjected to practices like FGM.</p>
                    <p>They were raised to believe their place was in the home. But when tragedy strikes, when a husband passes away or becomes unable to provide; these same women, who were never given the tools to be independent, are suddenly expected to feed, clothe, and educate their children alone.</p>
                    <p>This cycle of oppression continues to trap younger generations. Girls aged 17 to 25, often dropouts due to early pregnancies or forced marriages, find themselves on the same path, becoming full-time housewives and caregivers, further dragging the community behind.</p>
                    <a href="{{ route('public.home') }}#donate" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold mt-2">Make a Donation &raquo;</a>
                </div>
                <div class="col-lg-6">
                    <img src="{{ asset('images/about-challenge.jpg') }}" alt="Women artisans crafting together outdoors" class="img-fluid rounded-1 shadow-sm w-100 object-fit-cover" style="height: 460px;">
                </div>
            </div>
        </div>
    </section>

    {{-- Section 4: Our Solution: Stitching a New Story --}}
    <section class="py-5 border-bottom">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5 order-lg-1 order-2">
                    <img src="{{ asset('images/about-solution.jpg') }}" alt="Our Solution: Stitching a New Story" class="img-fluid rounded-1 shadow-sm w-100 object-fit-cover" style="height: 520px; object-position: top;">
                </div>
                <div class="col-lg-7 order-lg-2 order-1 small">
                    <h2 class="h4 fw-bold mb-3">Our Solution: Stitching a New Story</h2>
                    <p>Mama Stitches was born to break this cycle. We offer a sustainable solution rooted in the community’s own rich cultural heritage. For generations, Pokot women have expressed themselves through intricate beadwork and crochet—crafts like the ceremonial soniok necklaces, the ochre-covered adado ornaments, and the delicate asparagus-stem discs. What was once just a leisure activity or cultural practice can now become a lifeline.</p>
                    <p class="fw-semibold mb-2">Here’s how we create change:</p>
                    <ul class="mb-4">
                        <li class="mb-2"><strong>Empowerment Through Skills:</strong> We provide training in crocheting and beading, turning innate creativity into marketable skills.</li>
                        <li class="mb-2"><strong>A Global Platform:</strong> We are developing an e-commerce platform where these women can showcase and sell their handmade products to a global audience who value ethically made, unique goods. This gives them direct access to the marketplace and a fair share of the profits.</li>
                        <li class="mb-2"><strong>Amplifying Voices:</strong> Through social media (Instagram, Facebook, Pinterest), we share not just the beautiful products, but the powerful stories of resilience and creativity behind each stitch and bead, building a community of conscious supporters.</li>
                        <li><strong>Building a Sustainable Ecosystem:</strong> A portion of our proceeds and donations will be reinvested into the community to support training programs, provide materials, and aid children in regions affected by banditry. By investing in a woman, we uplift an entire family and future generations.</li>
                    </ul>
                    <a href="{{ route('public.our-impact') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Our Impact</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 5: Mama Stitches Inspiration --}}
    <section class="py-5 border-bottom">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-7 small">
                    <h2 class="h4 fw-bold mb-2">Mama Stitches Inspiration</h2>
                    <p class="fw-semibold">Founder Inspiration Story – Ruth Chepkemoi Lemtukei</p>
                    <p>Mama Stitches was inspired by a mother’s quiet strength and the dreams she was forced to bury.</p>
                    <p>Growing up, I watched my mother crochet the most beautiful seat covers, sweaters, and table decorations. To her, it was simply a skill, something she had learned and carried naturally. At the time, I never thought much of it. Even in primary school, when I saw classmates crocheting with bamboo hooks, I wasn’t interested.</p>
                    <p>Years later, while in university, something shifted. One evening, almost randomly, I picked up a hook and thread. Without a tutorial, without guidance, I began to crochet. And in that moment, I realized this was more than a hobby. It was a passion rooted in heritage.</p>
                    <p>But as I reflected deeper, I saw a bigger and far more painful story.</p>
                    <p>I began to understand the weight my mother carried. She possessed extraordinary creativity and skill, yet she was never given the opportunity to venture into it fully. The oppressive societal norms of her time held her back: she faced forced marriage, the trauma of Female Genital Mutilation (FGM), and a culture that reduced her worth to domesticity. No matter how talented she was, the door to independence, to embracing her craft as a source of livelihood and identity, was slammed shut before she could ever walk through it.</p>
                    <p>In my community, so many women like my mother carried this same creative fire. They knew how to bead, crochet, and create beautiful ornaments. Yet they were never given the chance to turn those skills into independence. They sacrificed their dreams due to early marriages, lack of education, systemic patriarchy, and cultural expectations that confined them to caregiving roles.</p>
                    <p>Mama Stitches was born to change that narrative to ensure that no woman with a gift is ever denied the opportunity to thrive because of the circumstances of her birth.</p>
                    <a href="{{ route('public.our-impact') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold mt-2">Read More</a>
                </div>
                <div class="col-lg-5">
                    <img src="{{ asset('images/about-inspiration.jpg') }}" alt="Mama Stitches Inspiration — Founder Story" class="img-fluid rounded-1 shadow-sm w-100 object-fit-cover" style="height: 520px; object-position: top;">
                </div>
            </div>
        </div>
    </section>

    {{-- Section 6: Products CTA --}}
    <section class="py-5 text-center">
        <div class="container">
            <h2 class="h4 fw-bold mb-3">Products</h2>
            <a href="{{ route('public.shop.index') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Shop Our Products</a>
        </div>
    </section>
@endsection
