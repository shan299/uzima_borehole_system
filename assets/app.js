document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('form[data-validate]').forEach(form=>{
    form.addEventListener('submit',event=>{
      if(!form.checkValidity()){event.preventDefault();form.reportValidity();return;}
      for(const field of form.querySelectorAll('input[type="number"]')){
        if(field.value!=='' && Number(field.value)<0){event.preventDefault();field.setCustomValidity('Value cannot be negative.');field.reportValidity();field.setCustomValidity('');return;}
      }
    });
  });
});
