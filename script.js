// Инициализация AOS (анимации)
AOS.init({
  duration: 800,
  once: true,
  offset: 100
});

// UTM-метки
function getUTMParams() {
  const urlParams = new URLSearchParams(window.location.search);
  const utm_source = urlParams.get('utm_source') || 'organic';
  const utm_medium = urlParams.get('utm_medium') || '';
  const utm_campaign = urlParams.get('utm_campaign') || '';
  
  // Заполняем скрытые поля
  document.getElementById('utm_source').value = utm_source;
  document.getElementById('utm_medium').value = utm_medium;
  document.getElementById('utm_campaign').value = utm_campaign;
  document.getElementById('modal_utm_source').value = utm_source;
}

getUTMParams();

// Проверка проблем
function checkPains() {
  const checkboxes = document.querySelectorAll('#pains input[type="checkbox"]');
  const checked = Array.from(checkboxes).filter(cb => cb.checked).length;
  const resultBlock = document.getElementById('pain-result');
  const scoreSpan = document.getElementById('pain-score');
  
  scoreSpan.textContent = checked;
  
  if (checked >= 3) {
    resultBlock.classList.remove('d-none');
  } else {
    resultBlock.classList.add('d-none');
  }
}

// Показ решения проблемы
function showSolution(button) {
  const solution = button.nextElementSibling;
  solution.classList.toggle('d-none');
  button.textContent = solution.classList.contains('d-none') ? 'Решение →' : 'Свернуть ↑';
}

// Выбор продукта
function selectProduct(productName) {
  document.getElementById('selected_product').value = productName;
  document.getElementById('modal_selected_product').value = productName;
  const modal = new bootstrap.Modal(document.getElementById('consultModal'));
  modal.show();
}

// Калькулятор ROI
function calculateROI() {
  const revenue = parseFloat(document.getElementById('currentRevenue').value) || 1000;
  const margin = parseFloat(document.getElementById('margin').value) || 20;
  const growth = parseFloat(document.getElementById('growth').value) || 15;
  
  const additionalRevenue = revenue * growth / 100;
  const additionalProfit = additionalRevenue * margin / 100;
  const investment = 1.5; // млн ₽
  const roi = (additionalProfit / investment) * 100;
  const payback = (investment / additionalProfit) * 12;
  
  document.getElementById('additionalProfit').textContent = `+${additionalProfit.toFixed(1)} млн ₽`;
  document.getElementById('investment').textContent = `${investment} млн ₽`;
  document.getElementById('roi').textContent = `${roi.toFixed(0)}%`;
  document.getElementById('payback').textContent = payback.toFixed(1);
}

calculateROI();

// Таймер обратного отсчета
function startCountdown() {
  const endDate = new Date('2024-12-25T23:59:59').getTime();
  
  const timer = setInterval(() => {
    const now = new Date().getTime();
    const distance = endDate - now;
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    document.getElementById('countdown-timer').innerHTML = 
      `${days}д ${hours}ч ${minutes}м ${seconds}с`;
    
    if (distance < 0) {
      clearInterval(timer);
      document.getElementById('countdown-timer').innerHTML = "Акция завершена";
    }
  }, 1000);
}

startCountdown();

// Валидация формы
document.getElementById('mainForm').addEventListener('submit', function(e) {
  e.preventDefault();
  sendForm(this);
});

document.getElementById('modalForm').addEventListener('submit', function(e) {
  e.preventDefault();
  sendForm(this);
});

document.getElementById('checklistForm').addEventListener('submit', function(e) {
  e.preventDefault();
  sendForm(this);
});

// Отправка формы
function sendForm(form) {
  // reCAPTCHA v3
  grecaptcha.ready(() => {
    grecaptcha.execute('6LeIxAcZAAAAAJcZVRqyHh87NZ45678xyz', {action: 'submit'}).then((token) => {
      const formData = new FormData(form);
      formData.append('recaptcha_token', token);
      
      fetch('send.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.status === 'success') {
          alert('✅ Заявка отправлена! Я свяжусь с вами в течение 2 часов.');
          form.reset();
          bootstrap.Modal.getInstance(form.closest('.modal'))?.hide();
        } else {
          alert('❌ Ошибка: ' + data.message);
        }
      })
      .catch(error => {
        alert('❌ Ошибка сети. Попробуйте позже.');
      });
    });
  });
}

// Скачать кейс
function downloadCase(type) {
  const modal = new bootstrap.Modal(document.getElementById('checklistModal'));
  modal.show();
}

// Тест на подходимость
function startTest() {
  alert('Тест пока в разработке. Оставьте заявку, и мы проведем персональную оценку.');
  const modal = new bootstrap.Modal(document.getElementById('consultModal'));
  modal.show();
}

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }
  });
});