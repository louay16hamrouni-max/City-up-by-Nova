document.addEventListener("submit", e => { const msg=e.target.dataset.mobConfirm; if(msg && !window.confirm(msg)) e.preventDefault(); });
document.addEventListener("click", e => {if(e.target.closest("[data-mob-print]")) window.print();});
