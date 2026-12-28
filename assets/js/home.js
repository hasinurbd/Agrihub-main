/* Public pages: language, light/dark, product filter and the cart. */
(function () {
    "use strict";

    var BN = {
        "Home": "হোম",
        "Cart": "কার্ট",
        "Login": "লগইন",
        "My dashboard": "আমার ড্যাশবোর্ড",
        "Log out": "লগআউট",
        "Shop fresh produce": "তাজা পণ্য কিনুন",
        "All": "সব", "Vegetables": "সবজি", "Fruits & Berries": "ফল", "Grains & Cereals": "শস্য",
        "Dairy & Cold Chain": "দুগ্ধজাত", "Oils & Seeds": "তেল ও বীজ",
        "Add to cart": "কার্টে যোগ করুন",
        "Show all products": "সব পণ্য দেখুন",
        "Nothing is on sale right now. Products appear here as soon as they are listed.": "এখন কিছু বিক্রি হচ্ছে না। পণ্য যোগ করা হলেই এখানে দেখা যাবে।",
        "Your cart": "আপনার কার্ট",
        "Order placed. We will call you to confirm it.": "অর্ডার দেওয়া হয়েছে। নিশ্চিত করতে আমরা আপনাকে ফোন করব।",
        "Your cart is empty. Add something from the produce list.": "আপনার কার্ট খালি। পণ্যের তালিকা থেকে কিছু যোগ করুন।",
        "See fresh produce": "তাজা পণ্য দেখুন",
        "Update": "আপডেট", "Remove": "বাদ দিন", "Total": "মোট",
        "Log in to place your order. Your cart will still be here.": "অর্ডার দিতে লগইন করুন। কার্টের পণ্য থেকে যাবে।",
        "Log in to order": "লগইন করে অর্ডার দিন",
        "Name": "নাম", "Phone number": "ফোন নম্বর", "District": "জেলা", "Address": "ঠিকানা",
        "Place order": "অর্ডার দিন",
        "You pay when the order is delivered.": "পণ্য হাতে পেয়ে টাকা দেবেন।",
        "Your orders": "আপনার অর্ডার",
        "New": "নতুন", "Confirmed": "নিশ্চিত", "Delivered": "ডেলিভারি হয়েছে", "Cancelled": "বাতিল",
        "Skip to content": "মূল অংশে যান",
        "How it works": "কীভাবে কাজ করে",
        "Features": "সুবিধা",
        "Contact": "যোগাযোগ",
        "Follow every harvest from field to market": "মাঠ থেকে বাজার, প্রতিটি ফসলের খোঁজ রাখুন",
        "AgriHub keeps farmers, quality checks, cold storage, orders and deliveries in one place, for teams working anywhere in Bangladesh.": "কৃষক, মান যাচাই, হিমাগার, অর্ডার ও ডেলিভারি, সব এক জায়গায়। বাংলাদেশের যেকোনো প্রান্তে কাজ করা দলের জন্য।",
        "Create an account": "অ্যাকাউন্ট খুলুন",
        "Fresh produce on sale": "এখন যা বিক্রি হচ্ছে",
        "Every lot shows where it comes from, how much is left and its price today.": "প্রতিটি পণ্য কোন জেলার, কতটুকু আছে এবং আজকের দাম কত, সব দেখা যায়।",
        "From a field in Bogura to a shop in Dhaka": "বগুড়ার মাঠ থেকে ঢাকার দোকান",
        "Register the farm": "খামার নিবন্ধন করুন",
        "Add the farmer, their land and their crops. Each record gets its own ID.": "কৃষক, জমি ও ফসলের তথ্য দিন। প্রতিটি তথ্যের নিজস্ব আইডি থাকে।",
        "Check the harvest": "ফসল যাচাই করুন",
        "Log each batch, then grade it. Only approved batches can be sold.": "প্রতিটি ব্যাচ লিখে রাখুন, তারপর গ্রেড দিন। শুধু অনুমোদিত ব্যাচ বিক্রি করা যায়।",
        "Store and sell": "মজুদ ও বিক্রি করুন",
        "Approved stock goes to a warehouse or cold store. An order reserves what it needs.": "অনুমোদিত পণ্য গুদাম বা হিমাগারে যায়। অর্ডার এলে প্রয়োজনীয় পরিমাণ সংরক্ষিত হয়।",
        "Deliver and invoice": "ডেলিভারি ও ইনভয়েস",
        "Put the order on a vehicle, mark it delivered and send the buyer a PDF invoice.": "অর্ডার গাড়িতে তুলুন, পৌঁছালে চিহ্নিত করুন এবং ক্রেতাকে পিডিএফ ইনভয়েস পাঠান।",
        "What your team can do": "আপনার দল যা করতে পারবে",
        "At the farm": "খামারে",
        "Keep farmer profiles, land and crop calendars": "কৃষকের প্রোফাইল, জমি ও ফসলের সময়সূচি রাখুন",
        "Book tractors, harvesters and irrigation sets": "ট্রাক্টর, হারভেস্টার ও সেচযন্ত্র বুক করুন",
        "Schedule visits with crop experts": "কৃষি বিশেষজ্ঞের পরামর্শের সময় ঠিক করুন",
        "In the store": "গুদামে",
        "See available and reserved stock at a glance": "কতটুকু আছে ও কতটুকু সংরক্ষিত, এক নজরে দেখুন",
        "Get an alert when a cold store leaves its safe range": "হিমাগারের তাপমাত্রা নিরাপদ সীমার বাইরে গেলে সতর্কতা পান",
        "Compare crop prices and expected demand": "ফসলের দাম ও সম্ভাব্য চাহিদা তুলনা করুন",
        "On the road": "পথে",
        "Assign a vehicle and driver to each order": "প্রতিটি অর্ডারে গাড়ি ও চালক ঠিক করুন",
        "See vehicles and open orders on the 3D map": "থ্রিডি মানচিত্রে গাড়ি ও চলমান অর্ডার দেখুন",
        "Watch speed and cargo temperature": "গতি ও পণ্যের তাপমাত্রা দেখুন",
        "Chilli, Bogura": "মরিচ, বগুড়া", "Photos:": "ছবি:", "Planting": "রোপণ", "Growing": "বৃদ্ধি", "Harvest": "ফসল তোলা",
        "Cold store, Munshiganj": "হিমাগার, মুন্সিগঞ্জ", "Too warm. Alert sent.": "তাপমাত্রা বেশি। সতর্কতা পাঠানো হয়েছে।",
        "Bogura": "বগুড়া", "Dhaka": "ঢাকা", "On the way": "পথে আছে",
        "Send an email": "ইমেইল পাঠান",
        "Talk to us": "আমাদের সঙ্গে কথা বলুন",
        "Ask a question, or tell us what your farm, store or shop needs.": "প্রশ্ন করুন, অথবা আপনার খামার, গুদাম বা দোকানের কী দরকার তা জানান।",
        "United City, Badda, Dhaka": "ইউনাইটেড সিটি, বাড্ডা, ঢাকা",
        "Welcome back": "আবার স্বাগতম",
        "Email address": "ইমেইল ঠিকানা",
        "Password": "পাসওয়ার্ড",
        "Remember me": "আমাকে মনে রাখুন",
        "Show password": "পাসওয়ার্ড দেখান",
        "New to AgriHub?": "AgriHub-এ নতুন?",
        "Create your account": "আপনার অ্যাকাউন্ট খুলুন",
        "Full name": "পুরো নাম",
        "Password, at least 6 characters": "পাসওয়ার্ড, অন্তত ৬ অক্ষর",
        "Password again": "আবার পাসওয়ার্ড",
        "Create account": "অ্যাকাউন্ট খুলুন",
        "Already have an account?": "আগে থেকেই অ্যাকাউন্ট আছে?",
        "Your account is ready. Log in to continue.": "আপনার অ্যাকাউন্ট তৈরি। লগইন করুন।",
        "Back to top": "উপরে ফিরুন"
    };

    var lang = localStorage.getItem("agrihub_lang") === "bn" ? "bn" : "en";

    function setLang(next) {
        lang = next;
        document.documentElement.lang = lang;
        document.querySelectorAll("[data-t]").forEach(function (el) {
            if (!el.dataset.en) el.dataset.en = el.textContent;
            el.textContent = lang === "bn" ? el.dataset.bn || BN[el.dataset.en] || el.dataset.en : el.dataset.en;
        });
        document.querySelectorAll("[data-lang]").forEach(function (b) {
            b.setAttribute("aria-pressed", String(b.dataset.lang === lang));
        });
        localStorage.setItem("agrihub_lang", lang);
    }
    document.querySelectorAll("[data-lang]").forEach(function (b) {
        b.addEventListener("click", function () { setLang(b.dataset.lang); });
    });

    document.getElementById("themeToggle").addEventListener("click", function () {
        var dark = document.body.classList.toggle("theme-dark");
        localStorage.setItem("agrihub_theme", dark ? "dark" : "light");
    });

    /* ---------- From field to shop: the truck drives when you scroll here ---------- */

    var route = document.getElementById("route");
    if (route) {
        var lastStop = route.querySelector("li:nth-child(4)");
        var setEnd = function () { route.style.setProperty("--end", lastStop.offsetTop + "px"); };
        setEnd();
        addEventListener("resize", setEnd);
        if (!matchMedia("(prefers-reduced-motion: reduce)").matches) {
            route.classList.add("is-ready");
            new IntersectionObserver(function (entries) {
                var now = entries[entries.length - 1];
                if (now.intersectionRatio >= 0.45) { setEnd(); route.classList.add("is-go"); }
                else if (!now.isIntersecting) route.classList.remove("is-go");
            }, { threshold: [0, 0.45] }).observe(route);
        }
    }

    /* ---------- Features: one picture at a time ---------- */

    var stage = document.getElementById("featureStage");
    if (stage) {
        var scenes = Array.from(stage.querySelectorAll(".feature"));
        var pause = document.getElementById("featurePause");
        var still = matchMedia("(prefers-reduced-motion: reduce)").matches;
        var PAUSE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>';
        var PLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4l13 8-13 8z"/></svg>';

        var show = function (scene) {
            scenes.forEach(function (s) {
                s.classList.toggle("is-on", s === scene);
                s.querySelector("h3 button").setAttribute("aria-expanded", String(s === scene));
            });
        };
        var play = function (on) {
            stage.classList.toggle("is-playing", on);
            pause.innerHTML = on ? PAUSE : PLAY;
            pause.setAttribute("aria-label", on ? "Pause the pictures" : "Play the pictures");
        };

        scenes.forEach(function (scene, i) {
            var title = scene.querySelector("h3"), list = scene.querySelector("ul");
            var button = document.createElement("button");
            button.type = "button";
            button.append.apply(button, title.childNodes);
            title.append(button);
            var body = document.createElement("div");
            body.className = "feature-body";
            list.before(body);
            body.append(list);
            var time = document.createElement("span");
            time.className = "feature-time";
            title.after(time);
            time.addEventListener("animationend", function () { if (!still) show(scenes[(i + 1) % scenes.length]); });
            button.addEventListener("click", function () { play(false); show(scene); });
            // Wait while someone is reading the list.
            scene.addEventListener("mouseenter", function () { stage.classList.add("is-waiting"); });
            scene.addEventListener("mouseleave", function () { stage.classList.remove("is-waiting"); });
        });
        pause.addEventListener("click", function () { play(!stage.classList.contains("is-playing")); });
        stage.classList.add("is-live");
        play(false);
        // The first picture starts when the section comes into view, and stops when it leaves.
        var wanted = !still;
        pause.hidden = still;
        pause.addEventListener("click", function () { wanted = stage.classList.contains("is-playing"); });
        stage.addEventListener("click", function (event) { if (event.target.closest("h3 button")) wanted = false; });
        show(still ? scenes[0] : null);
        new IntersectionObserver(function (entries) {
            var seen = entries[entries.length - 1].isIntersecting;
            if (seen && !stage.querySelector(".is-on")) show(scenes[0]);
            if (wanted) play(seen);
        }, { threshold: 0.3 }).observe(stage);
    }

    /* ---------- Login popup ---------- */

    var box = document.getElementById("loginBox");
    if (box && box.showModal) {
        var forms = Array.from(box.querySelectorAll("form"));
        var done = box.querySelector("[data-login-done]");
        var LOGIN_BN = {
            "Invalid email or password.": "ইমেইল বা পাসওয়ার্ড ভুল।",
            "Passwords do not match.": "দুটি পাসওয়ার্ড মেলেনি।",
            "An account with this email already exists.": "এই ইমেইলে আগে থেকেই অ্যাকাউন্ট আছে।"
        };

        var openLogin = function (view) {
            forms.forEach(function (form) { form.hidden = form.dataset.view !== view; });
            if (!box.matches(":modal")) { box.close(); box.showModal(); }
            var form = forms.find(function (f) { return !f.hidden; });
            var empty = form.querySelector("input:not([type=hidden]):not([type=checkbox]):placeholder-shown, input:invalid");
            if (empty) empty.focus();
        };
        // Opened by the address (?login=1): show it as a popup, and keep the address clean.
        if (box.open) {
            openLogin(forms.find(function (f) { return !f.hidden; }).dataset.view);
            history.replaceState(null, "", location.pathname);
        }
        document.querySelectorAll("[data-login-view]").forEach(function (link) {
            link.addEventListener("click", function (event) { event.preventDefault(); done.hidden = true; openLogin(link.dataset.loginView); });
        });
        box.querySelector("[data-login-close]").addEventListener("click", function () { box.close(); });
        var pressedOutside = false;
        box.addEventListener("mousedown", function (event) { pressedOutside = event.target === box && !inside(event); });
        box.addEventListener("click", function (event) { if (pressedOutside && event.target === box && !inside(event)) box.close(); });
        var inside = function (event) {
            var r = box.getBoundingClientRect();
            return event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
        };
        box.querySelector("[data-show-password]").addEventListener("change", function (event) {
            forms[0].elements.password.type = event.target.checked ? "text" : "password";
        });

        forms.forEach(function (form) {
            form.addEventListener("submit", function (event) {
                event.preventDefault();
                var button = form.querySelector("[type=submit]");
                var bad = form.querySelector(".notice-bad");
                var body = new URLSearchParams(new FormData(form));
                body.set("reply", "json");
                button.disabled = true;
                bad.hidden = true;
                fetch(form.action, { method: "POST", credentials: "same-origin", body: body })
                    .then(function (response) { return response.json(); })
                    .then(function (result) {
                        button.disabled = false;
                        if (result.error) {
                            bad.textContent = lang === "bn" ? LOGIN_BN[result.error] || result.error : result.error;
                            bad.hidden = false;
                        } else if (form.dataset.view === "register") {
                            forms[0].elements.email.value = form.elements.email.value;
                            form.reset();
                            done.hidden = false;
                            openLogin("login");
                        } else {
                            location.href = result.go;
                        }
                    })
                    .catch(function () {
                        button.disabled = false;
                        bad.textContent = lang === "bn" ? "সার্ভারে সংযোগ হয়নি। আবার চেষ্টা করুন।" : "Could not reach the server. Please try again.";
                        bad.hidden = false;
                    });
            });
        });
    }

    /* ---------- Product filter ---------- */

    var lots = Array.from(document.querySelectorAll(".lot"));
    var tabs = Array.from(document.querySelectorAll("#produceTabs button"));
    var more = document.getElementById("showAll");
    var FIRST = 8;

    function filter(category, all) {
        var match = lots.filter(function (lot) { return !category || lot.dataset.category === category; });
        lots.forEach(function (lot) { lot.hidden = true; });
        match.forEach(function (lot, i) { lot.hidden = !all && i >= FIRST; });
        tabs.forEach(function (tab) { tab.setAttribute("aria-pressed", String(tab.dataset.category === category)); });
        more.hidden = all || match.length <= FIRST;
        more.onclick = function () { filter(category, true); };
    }
    if (more) {
        tabs.forEach(function (tab) { tab.addEventListener("click", function () { filter(tab.dataset.category, false); }); });
        filter("", false);
    }

    /* ---------- Cart ---------- */

    var toast = document.getElementById("toast");
    var toastTimer;

    function say(text, bad) {
        toast.textContent = text;
        toast.classList.toggle("is-bad", !!bad);
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.hidden = true; }, 3500);
    }

    // "Add to cart" buttons in the list and in the map's card.
    document.addEventListener("click", function (event) {
        var button = event.target.closest("[data-add]");
        if (!button) return;
        event.preventDefault();
        button.disabled = true;
        fetch("cart.php", {
            method: "POST",
            credentials: "same-origin",
            body: new URLSearchParams({ action: "add", id: button.dataset.add, reply: "json" })
        }).then(function (response) { return response.json(); }).then(function (result) {
            var badge = document.getElementById("cartCount");
            badge.textContent = result.count;
            badge.hidden = !result.count;
            say(result.error || (lang === "bn" ? "কার্টে যোগ হয়েছে।" : "Added to your cart."), result.error);
        }).catch(function () {
            say(lang === "bn" ? "যোগ করা যায়নি। আবার চেষ্টা করুন।" : "Could not add it. Please try again.", true);
        }).then(function () { button.disabled = false; });
    });

    // The Back button can show an old copy of this page with the wrong login button or cart.
    window.addEventListener("pageshow", function (event) { if (event.persisted) location.reload(); });

    setLang(lang);
})();
