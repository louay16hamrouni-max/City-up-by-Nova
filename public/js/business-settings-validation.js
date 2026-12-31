(() => {
  const form = document.querySelector('form[data-business-settings]');
  if (!form) return;
  const error = document.createElement('p');
  error.className = 'auth-error'; error.hidden = true; error.setAttribute('role','alert');
  form.prepend(error);
  const value = name => form.elements.namedItem(name).value;
  form.addEventListener('submit', event => {
    const opens=value('opens'), closes=value('closes'), a=value('promo_start'), b=value('promo_end');
    const cap=Number(value('capacity')), discount=Number(value('discount'));
    let message='';
    if (!Number.isInteger(cap)||cap<1||cap>10000||!Number.isInteger(discount)||discount<0||discount>100) message='Capacity and discount must be whole numbers within the allowed range.';
    else if (!/^([01]\d|2[0-3]):00$/.test(opens)||!/^([01]\d|2[0-3]):00$/.test(closes)||opens>=closes) message='Choose whole-hour opening and closing times, with opening before closing.';
    else if (Boolean(a)!==Boolean(b)||(a&&a>b)||(discount>0&&!a)) message='Choose a valid promotion period.';
    else if (Boolean(value('latitude'))!==Boolean(value('longitude'))) message='Enter both map coordinates, or leave both empty.';
    error.hidden=!message;error.textContent=message;
    if(message)event.preventDefault();
  });
})();
