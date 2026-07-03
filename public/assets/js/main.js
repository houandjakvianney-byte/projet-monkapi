

document.addEventListener('DOMContentLoaded', () => {

  
  const alerts = document.querySelectorAll('.alert');
  alerts.forEach(alert => {
      
      if (!alert.classList.contains('alert--error')) {
          setTimeout(() => {
              alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
              alert.style.opacity = '0';
              alert.style.transform = 'translateY(-10px)';
              setTimeout(() => alert.remove(), 400);
          }, 5000);
      }
  });

  
  const titreInput = document.getElementById('titre');
  const countDisplay = document.getElementById('titre-count');
  
  if (titreInput && countDisplay) {
      const updateCount = () => {
          const len = titreInput.value.length;
          const max = titreInput.getAttribute('maxlength') || 160;
          countDisplay.textContent = `${len} / ${max}`;
          
          if (len >= max - 10) {
              countDisplay.classList.add('is-limit');
          } else {
              countDisplay.classList.remove('is-limit');
          }
      };
      
      titreInput.addEventListener('input', updateCount);
      updateCount(); 
  }

  
  const accordionTriggers = document.querySelectorAll('.accordion__trigger');
  
  accordionTriggers.forEach(trigger => {
      trigger.addEventListener('click', () => {
          const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
          const bodyId = trigger.getAttribute('aria-controls');
          const body = document.getElementById(bodyId);
          
          
          accordionTriggers.forEach(otherTrigger => {
              if (otherTrigger !== trigger) {
                  otherTrigger.setAttribute('aria-expanded', 'false');
                  const otherBodyId = otherTrigger.getAttribute('aria-controls');
                  const otherBody = document.getElementById(otherBodyId);
                  if (otherBody) otherBody.classList.remove('is-open');
              }
          });
          
          
          trigger.setAttribute('aria-expanded', !isExpanded);
          if (body) {
              if (!isExpanded) {
                  body.classList.add('is-open');
              } else {
                  body.classList.remove('is-open');
              }
          }
      });
  });

  
  
  
  document.addEventListener('click', (e) => {
      const nav = document.getElementById('main-nav');
      const toggleBtn = document.querySelector('.nav-toggle');
      if (nav && nav.classList.contains('is-open') && toggleBtn) {
          if (!nav.contains(e.target) && !toggleBtn.contains(e.target)) {
              nav.classList.remove('is-open');
              toggleBtn.setAttribute('aria-expanded', 'false');
              toggleBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
          }
      }
  });

  
  const baseUrl = document.querySelector('meta[name="app-base-url"]')?.content ?? '';

  document.querySelectorAll('.btn-feedback').forEach(btn => {
      btn.addEventListener('click', async (e) => {
          e.preventDefault();
          e.stopPropagation();

          const faqId = btn.dataset.id
              || btn.closest('.faq-feedback')?.id?.replace('feedback-', '');
          const vote = btn.dataset.vote;
          if (!faqId || !vote) return;

          const container = document.getElementById(`feedback-${faqId}`);
          if (!container || container.dataset.voted === '1') return;

          container.querySelectorAll('.btn-feedback').forEach(b => { b.disabled = true; });

          try {
              const res = await fetch(`${baseUrl}/api/faq-feedback.php`, {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify({ faq_id: parseInt(faqId, 10), vote })
              });

              const data = await res.json();

              if (res.ok && data.success) {
                  container.dataset.voted = '1';
                  const ouiCount = container.querySelector('[data-type="oui"]');
                  const nonCount = container.querySelector('[data-type="non"]');
                  if (ouiCount) ouiCount.textContent = data.utile_oui;
                  if (nonCount) nonCount.textContent = data.utile_non;
                  const label = container.querySelector('.faq-feedback__label');
                  if (label) {
                      label.innerHTML = '<i class="fa-solid fa-circle-check" style="color:#10B981;margin-right:6px"></i>Merci pour votre retour !';
                  }
              } else {
                  container.querySelectorAll('.btn-feedback').forEach(b => { b.disabled = false; });
                  alert(data.error || 'Une erreur est survenue.');
              }
          } catch (err) {
              container.querySelectorAll('.btn-feedback').forEach(b => { b.disabled = false; });
              alert('Erreur de connexion au serveur.');
          }
      });
  });

});
