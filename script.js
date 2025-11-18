// ===============================
// TELEGRAM BOT SOZLAMALARI
// ===============================
const TELEGRAM_BOT_TOKEN = '8239525260:AAHrOkYbY2kemM8WvlNIcNbxdjuygjZQz2M';
const TELEGRAM_CHAT_ID = '8287144760';

// ===============================
// PAGE NAVIGATION
// ===============================
function changePage(page) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(page).classList.add('active');
    
    document.querySelectorAll('.nav-links a').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-page') === page) link.classList.add('active');
    });
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    if (window.innerWidth <= 968) {
        const navLinks = document.getElementById('navLinks');
        const menuBtn = document.querySelector('.mobile-menu-btn');
        if (navLinks) navLinks.classList.remove('active');
        if (menuBtn) menuBtn.classList.remove('active');
    }
}

// ===============================
// MOBILE MENU
// ===============================
function toggleMenu() {
    const navLinks = document.getElementById('navLinks');
    const menuBtn = document.querySelector('.mobile-menu-btn');
    if (navLinks) navLinks.classList.toggle('active');
    if (menuBtn) menuBtn.classList.toggle('active');
}

// ===============================
// NAVIGATION LINKS
// ===============================
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.nav-links a').forEach(link => {
        link.addEventListener('click', e => {
            e.preventDefault();
            const page = link.getAttribute('data-page');
            if (page) changePage(page);
        });
    });
});

// ===============================
// CLOSE MENU ON OUTSIDE CLICK
// ===============================
document.addEventListener('click', e => {
    const navLinks = document.getElementById('navLinks');
    const menuBtn = document.querySelector('.mobile-menu-btn');
    
    if (window.innerWidth <= 968 && navLinks && navLinks.classList.contains('active')) {
        if (!navLinks.contains(e.target) && !menuBtn.contains(e.target)) {
            navLinks.classList.remove('active');
            menuBtn.classList.remove('active');
        }
    }
});

// ===============================
// TELEGRAM GA YUBORISH
// ===============================
async function sendToTelegram(name, phone, course, additional) {
    const message = `
🆕 YANGI RO'YXATDAN O'TISH!

👤 Ism: ${name}
📞 Telefon: ${phone}
📚 Kurs: ${course}
💬 Qo'shimcha: ${additional || 'Yo\'q'}

⏰ Vaqt: ${new Date().toLocaleString('uz-UZ', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit'
})}
    `.trim();

    const url = `https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage`;
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                chat_id: TELEGRAM_CHAT_ID,
                text: message,
                parse_mode: 'HTML'
            })
        });

        if (response.ok) {
            return true;
        } else {
            console.error('Telegram xatosi:', await response.text());
            return false;
        }
    } catch (error) {
        console.error('Yuborishda xatolik:', error);
        return false;
    }
}

// ===============================
// FORMA YUBORISH FUNKSIYASI
// ===============================
async function handleSubmit(event) {
    event.preventDefault();
    
    const form = event.target;
    
    // Ma'lumotlarni olish
    const nameInput = form.querySelector('input[name="name"]') || form.querySelector('input[type="text"]');
    const phoneInput = form.querySelector('input[name="phone"]') || form.querySelector('input[type="tel"]');
    const courseSelect = form.querySelector('select[name="course"]') || form.querySelector('select');
    const additionalTextarea = form.querySelector('textarea[name="additional"]') || form.querySelector('textarea');
    
    if (!nameInput || !phoneInput || !courseSelect) {
        alert('⚠️ Forma noto\'g\'ri yuklangan. Sahifani yangilang!');
        return false;
    }
    
    const name = nameInput.value.trim();
    const phone = phoneInput.value.trim();
    const course = courseSelect.value;
    const additional = additionalTextarea ? additionalTextarea.value.trim() : '';

    // Validatsiya
    if (!name || !phone || !course) {
        alert('⚠️ DIQQAT!\n\nIltimos barcha majburiy maydonlarni to\'ldiring:\n• Ism\n• Telefon\n• Kurs');
        return false;
    }

    // Tugmani o'chirish
    const submitBtn = form.querySelector('.submit-btn') || form.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = '⏳ YUBORILMOQDA...';
    submitBtn.disabled = true;
    submitBtn.style.opacity = '0.7';
    submitBtn.style.cursor = 'not-allowed';

    // Telegram ga yuborish
    const success = await sendToTelegram(name, phone, course, additional);

    if (success) {
        alert('✅ MUVAFFAQIYATLI!\n\n📞 Tez orada siz bilan bog\'lanamiz!\n\n🎁 30% CHEGIRMA:\n• Do\'stingiz bilan keling\n• 2+ ta kursga yoziling');
        form.reset();
    } else {
        alert('❌ XATOLIK YUZ BERDI!\n\nIltimos qaytadan urinib ko\'ring yoki\nto\'g\'ridan-to\'g\'ri qo\'ng\'iroq qiling:\n\n📞 +998 91 691 6699\n📞 +998 95 092 6699');
    }

    // Tugmani qayta yoqish
    submitBtn.textContent = originalText;
    submitBtn.disabled = false;
    submitBtn.style.opacity = '1';
    submitBtn.style.cursor = 'pointer';

    return false;
}

// ===============================
// KURSGA YOZILISH
// ===============================
function enroll(course) {
    alert('✨ ' + course + ' kursiga qiziqish bildirdingiz!\n\n📞 Telefon:\n+998 91 691 6699\n+998 95 092 6699\n\n💰 30% CHEGIRMA:\n• Do\'st bilan keling\n• 2+ kurs tanlang');
    changePage('contact');
}