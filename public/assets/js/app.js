document.querySelectorAll('input[type="date"]').forEach(el=>{if(!el.value)el.min=new Date().toISOString().slice(0,10)});
