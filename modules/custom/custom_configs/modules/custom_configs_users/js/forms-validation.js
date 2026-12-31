(function (Drupal, once) {
  'use strict';

  function getWrapper(input) {
    return input.closest('.js-form-item') || input.closest('[class*="col-"]') || input.parentElement;
  }

  function getErrorId(input) {
    return (input.name || input.id || 'field').replace(/[^a-z0-9_-]/gi, '-') + '-error-js';
  }

  function setInvalidState(input, message) {
    var wrapper = getWrapper(input);
    var errorId = getErrorId(input);
    var existingError = document.getElementById(errorId);

    input.classList.add('is-invalid');
    input.setAttribute('aria-invalid', 'true');

    if (input.type === 'checkbox' && wrapper) {
      wrapper.style.border = '1px solid #dc3545';
      wrapper.style.borderRadius = '6px';
      wrapper.style.padding = '8px';
    }

    if (!existingError && wrapper) {
      var error = document.createElement('div');
      error.id = errorId;
      error.className = 'invalid-feedback d-block';
      error.textContent = message;
      wrapper.appendChild(error);
    }
    else if (existingError) {
      existingError.textContent = message;
    }
  }

  function clearInvalidState(input) {
    if (!input) {
      return;
    }

    var wrapper = getWrapper(input);
    var existingError = document.getElementById(getErrorId(input));

    input.classList.remove('is-invalid');
    input.removeAttribute('aria-invalid');

    if (input.type === 'checkbox' && wrapper) {
      wrapper.style.border = '';
      wrapper.style.borderRadius = '';
      wrapper.style.padding = '';
    }

    if (existingError) {
      existingError.remove();
    }
  }

  function digitsOnly(value) {
    return (value || '').replace(/\D/g, '');
  }

  function isInputVisible(input) {
    if (!input) {
      return false;
    }

    if (input.disabled || input.type === 'hidden') {
      return false;
    }

    if (input.offsetParent === null && input.getClientRects().length === 0) {
      return false;
    }

    return true;
  }

  function validateField(input, message, testFn) {
    if (!isInputVisible(input)) {
      clearInvalidState(input);
      return true;
    }

    var isValid = testFn(input);
    if (!isValid) {
      setInvalidState(input, message);
      return false;
    }

    clearInvalidState(input);
    return true;
  }

  function bindRealtimeValidation(input, validator) {
    if (!input) {
      return;
    }

    var eventName = input.tagName === 'SELECT' || input.type === 'checkbox' || input.type === 'radio' ? 'change' : 'blur';
    input.addEventListener(eventName, validator);

    if (input.type !== 'checkbox' && input.type !== 'radio') {
      input.addEventListener('input', function () {
        if (input.classList.contains('is-invalid')) {
          validator();
        }
      });
    }
  }

  function focusFirstInvalid(form) {
    var firstInvalid = form.querySelector('.is-invalid, [aria-invalid="true"]');
    if (firstInvalid && typeof firstInvalid.focus === 'function') {
      firstInvalid.focus();
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }

  function initEmpresaValidation(form) {
    var cnpj = form.querySelector('input[name="field_cnpj"]');
    var termo = form.querySelector('input[name="field_termo"]');
    var pass = form.querySelector('input[name="pass"]');
    var passConfirm = form.querySelector('input[name="pass_confirm"]');

    var rules = [
      {
        input: form.querySelector('input[name="name"]'),
        message: 'Informe o nome de usuário.',
        validate: function (input) {
          return input.value.trim().length > 0;
        }
      },
      {
        input: form.querySelector('input[name="mail"]'),
        message: 'Informe um e-mail válido.',
        validate: function (input) {
          return input.value.trim().length > 0 && input.checkValidity();
        }
      },
      {
        input: pass,
        message: 'Informe uma senha com no mínimo 8 caracteres.',
        validate: function (input) {
          return input.value.length >= 8;
        }
      },
      {
        input: passConfirm,
        message: 'Confirme a senha informada.',
        validate: function (input) {
          return input.value.length > 0 && pass && input.value === pass.value;
        }
      },
      {
        input: form.querySelector('input[name="field_razao_social"]'),
        message: 'Informe a razão social.',
        validate: function (input) {
          return input.value.trim().length > 0;
        }
      },
      {
        input: form.querySelector('input[name="field_responsavel_nome"]'),
        message: 'Informe o nome do responsável pelo cadastro.',
        validate: function (input) {
          return input.value.trim().length > 0;
        }
      }
    ];

    function validateDocumento() {
      clearInvalidState(cnpj);

      var cnpjDigits = cnpj ? digitsOnly(cnpj.value) : '';

      if (cnpjDigits) {
        return validateField(cnpj, 'Informe um CNPJ válido.', function (input) {
          return digitsOnly(input.value).length === 14;
        });
      }

      return validateField(cnpj, 'Informe o CNPJ da empresa.', function () {
        return false;
      });
    }

    function validateTermo() {
      return validateField(termo, 'Você precisa aceitar a Política de Privacidade.', function (input) {
        return !!input.checked;
      });
    }

    rules.forEach(function (rule) {
      bindRealtimeValidation(rule.input, function () {
        validateField(rule.input, rule.message, rule.validate);
      });
    });

    [cnpj].forEach(function (input) {
      bindRealtimeValidation(input, validateDocumento);
    });

    if (termo) {
      bindRealtimeValidation(termo, validateTermo);
    }

    form.addEventListener('submit', function (event) {
      var isValid = true;

      var inscricaoMunicipal = form.querySelector('input[name="field_inscricao_municipal"]');
      if (inscricaoMunicipal) {
        inscricaoMunicipal.value = digitsOnly(inscricaoMunicipal.value);
      }

      rules.forEach(function (rule) {
        if (!validateField(rule.input, rule.message, rule.validate)) {
          isValid = false;
        }
      });

      if (!validateDocumento()) {
        isValid = false;
      }

      if (!validateTermo()) {
        isValid = false;
      }

      if (!isValid) {
        event.preventDefault();
        event.stopPropagation();
        focusFirstInvalid(form);
      }
    });
  }

  function disponibilidadeUrl() {
    var settings = window.drupalSettings || {};
    var config = settings.cadastroCandidatoDisponibilidade || {};
    return config.url || '';
  }

  function consultarDisponibilidade(payload) {
    var url = disponibilidadeUrl();
    if (!url) {
      return Promise.resolve(null);
    }

    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(payload)
    }).then(function (response) {
      if (!response.ok) {
        return null;
      }
      return response.json();
    }).catch(function () {
      return null;
    });
  }

  function initCandidatoValidation(form) {
    var nameInput = form.querySelector('input[name="name"]');
    var emailInput = form.querySelector('input[name="mail"]');
    var passInput = form.querySelector('input[name="pass"]');
    var passConfirmInput = form.querySelector('input[name="pass_confirm"]');
    var cpfInput = form.querySelector('input[name="field_cpf"]');
    var telefoneInput = form.querySelector('input[name="field_telefone"]');
    var termoInput = form.querySelector('input[name="field_termo"]');

    var baseRules = [
      {
        input: nameInput,
        message: 'Informe o nome de usuário.',
        validate: function (input) {
          return input.value.trim().length >= 3;
        }
      },
      {
        input: emailInput,
        message: 'Informe um e-mail válido.',
        validate: function (input) {
          return input.value.trim().length > 0 && input.checkValidity();
        }
      },
      {
        input: passInput,
        message: 'A senha deve ter no mínimo 8 caracteres.',
        validate: function (input) {
          return input.value.length >= 8;
        }
      },
      {
        input: passConfirmInput,
        message: 'A confirmação de senha não confere.',
        validate: function (input) {
          return input.value.length > 0 && passInput && input.value === passInput.value;
        }
      },
      {
        input: cpfInput,
        message: 'O CPF deve conter 11 dígitos.',
        validate: function (input) {
          var digits = digitsOnly(input.value);
          return digits.length === 0 || digits.length === 11;
        }
      },
      {
        input: telefoneInput,
        message: 'Informe um WhatsApp com 11 dígitos.',
        validate: function (input) {
          return digitsOnly(input.value).length === 11;
        }
      },
      {
        input: termoInput,
        message: 'Você precisa aceitar o termo para concluir o cadastro.',
        validate: function (input) {
          return !!input.checked;
        }
      }
    ];

    function currentRequiredInputs() {
      return Array.prototype.slice.call(form.querySelectorAll('[required]')).filter(function (input) {
        return input.isConnected && baseRules.every(function (rule) {
          return rule.input !== input;
        });
      });
    }

    function requiredMessage(input) {
      var label = input.id ? form.querySelector('label[for="' + input.id + '"]') : null;
      var labelText = label ? label.textContent.replace('*', '').trim() : 'campo';
      return 'Preencha o campo ' + labelText + '.';
    }

    function validateRequiredField(input) {
      return validateField(input, requiredMessage(input), function (currentInput) {
        if (currentInput.type === 'checkbox' || currentInput.type === 'radio') {
          return currentInput.checked;
        }
        return currentInput.value.trim().length > 0;
      });
    }

    function isValidBirthDate(value) {
      var trimmed = (value || '').trim();
      if (!/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) {
        return false;
      }
      var parts = trimmed.split('-');
      var year = parseInt(parts[0], 10);
      var month = parseInt(parts[1], 10);
      var day = parseInt(parts[2], 10);
      var date = new Date(Date.UTC(year, month - 1, day));
      if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
        return false;
      }
      var today = new Date();
      var todayUtc = Date.UTC(today.getFullYear(), today.getMonth(), today.getDate());
      return date.getTime() <= todayUtc;
    }

    function validateBirthDateField() {
      var input = form.querySelector('input[name="field_data_nascimento"]');
      if (!input || input.value.trim() === '') {
        return true;
      }
      return validateField(input, 'Informe uma data de nascimento válida.', function (currentInput) {
        return isValidBirthDate(currentInput.value);
      });
    }

    function institutionRowStarted(index) {
      var prefixes = ['inst_nome_', 'inst_endereco_', 'inst_numero_', 'inst_cep_', 'inst_bairro_', 'inst_cidade_', 'inst_estado_'];
      return prefixes.some(function (prefix) {
        var input = form.querySelector('[name="' + prefix + index + '"]');
        return !!(input && String(input.value || '').trim() !== '');
      });
    }

    function validateInstitutionRows() {
      var isValid = true;
      Array.prototype.slice.call(form.querySelectorAll('input[name^="inst_nome_"]')).forEach(function (nameInput) {
        var match = /^inst_nome_(\d+)$/.exec(nameInput.name || '');
        if (!match || match[1] === '0') {
          return;
        }
        if (institutionRowStarted(match[1]) && nameInput.value.trim() === '') {
          setInvalidState(nameInput, 'Informe o nome da instituição.');
          isValid = false;
        }
        else if (nameInput.classList.contains('is-invalid')) {
          clearInvalidState(nameInput);
        }
      });
      return isValid;
    }

    function bindRequiredInputs() {
      currentRequiredInputs().forEach(function (input) {
        if (input.getAttribute('data-candidato-required-bound') === '1') {
          return;
        }
        input.setAttribute('data-candidato-required-bound', '1');
        bindRealtimeValidation(input, function () {
          validateRequiredField(input);
        });
      });
    }

    form.candidatoBindRequired = bindRequiredInputs;

    function applyAvailabilityResult(result, requested) {
      var available = true;

      if (!result) {
        return true;
      }

      if (nameInput && requested.name && nameInput.value.trim() === requested.name && result.nameTaken) {
        setInvalidState(nameInput, 'Este nome de usuário já está em uso.');
        available = false;
      }

      if (emailInput && requested.mail && emailInput.value.trim() === requested.mail && result.mailTaken) {
        setInvalidState(emailInput, 'Este e-mail já está em uso.');
        available = false;
      }

      return available;
    }

    function checkAvailability(fields) {
      return consultarDisponibilidade(fields).then(function (result) {
        return applyAvailabilityResult(result, fields);
      });
    }

    function checkNameAvailability() {
      if (!nameInput || !validateField(nameInput, 'Informe o nome de usuário.', function (input) {
        return input.value.trim().length >= 3;
      })) {
        return Promise.resolve(true);
      }

      return checkAvailability({ name: nameInput.value.trim() });
    }

    function checkMailAvailability() {
      if (!emailInput || !validateField(emailInput, 'Informe um e-mail válido.', function (input) {
        return input.value.trim().length > 0 && input.checkValidity();
      })) {
        return Promise.resolve(true);
      }

      return checkAvailability({ mail: emailInput.value.trim() });
    }

    baseRules.forEach(function (rule) {
      bindRealtimeValidation(rule.input, function () {
        validateField(rule.input, rule.message, rule.validate);
      });
    });

    if (nameInput) {
      nameInput.addEventListener('blur', function () {
        checkNameAvailability();
      });
    }

    if (emailInput) {
      emailInput.addEventListener('blur', function () {
        checkMailAvailability();
      });
    }

    bindRequiredInputs();

    var birthInput = form.querySelector('input[name="field_data_nascimento"]');
    if (birthInput) {
      bindRealtimeValidation(birthInput, validateBirthDateField);
    }

    var submitBtn = form.querySelector('.js-candidato-submit');

    function unlockCandidatoSubmit() {
      form.removeAttribute('data-candidato-submitting');
      form.removeAttribute('data-candidato-checking');
      if (!submitBtn) {
        return;
      }
      submitBtn.disabled = false;
      submitBtn.removeAttribute('aria-busy');
      submitBtn.removeAttribute('aria-disabled');
    }

    function lockCandidatoSubmit() {
      form.setAttribute('data-candidato-submitting', '1');
      if (!submitBtn) {
        return;
      }
      submitBtn.setAttribute('aria-busy', 'true');
      submitBtn.setAttribute('aria-disabled', 'true');
      // Desabilita no próximo tick para o navegador ainda enviar o valor do botão.
      window.setTimeout(function () {
        submitBtn.disabled = true;
      }, 0);
    }

    function markChecking() {
      form.setAttribute('data-candidato-checking', '1');
      if (!submitBtn) {
        return;
      }
      submitBtn.setAttribute('aria-busy', 'true');
      submitBtn.setAttribute('aria-disabled', 'true');
      submitBtn.disabled = true;
    }

    if (submitBtn) {
      submitBtn.addEventListener('click', function (event) {
        if (form.getAttribute('data-candidato-submitting') === '1' || form.getAttribute('data-candidato-checking') === '1') {
          event.preventDefault();
          event.stopPropagation();
        }
      });
    }

    window.addEventListener('pageshow', function (event) {
      if (event.persisted) {
        unlockCandidatoSubmit();
      }
    });

    form.addEventListener('submit', function (event) {
      if (form.getAttribute('data-candidato-submitting') === '1') {
        event.preventDefault();
        event.stopPropagation();
        return;
      }

      if (form.getAttribute('data-candidato-availability-ok') === '1') {
        form.removeAttribute('data-candidato-availability-ok');
        lockCandidatoSubmit();
        return;
      }

      var isValid = true;

      baseRules.forEach(function (rule) {
        if (!validateField(rule.input, rule.message, rule.validate)) {
          isValid = false;
        }
      });

      currentRequiredInputs().forEach(function (input) {
        if (!validateRequiredField(input)) {
          isValid = false;
        }
      });

      if (!validateBirthDateField()) {
        isValid = false;
      }

      if (!validateInstitutionRows()) {
        isValid = false;
      }

      if (!isValid) {
        event.preventDefault();
        event.stopPropagation();
        focusFirstInvalid(form);
        return;
      }

      event.preventDefault();
      event.stopPropagation();

      if (form.getAttribute('data-candidato-checking') === '1') {
        return;
      }

      markChecking();

      var payload = {};
      if (nameInput) {
        payload.name = nameInput.value.trim();
      }
      if (emailInput) {
        payload.mail = emailInput.value.trim();
      }

      checkAvailability(payload).then(function (available) {
        if (!available) {
          unlockCandidatoSubmit();
          focusFirstInvalid(form);
          return;
        }

        unlockCandidatoSubmit();
        form.setAttribute('data-candidato-availability-ok', '1');
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit(submitBtn || undefined);
        }
        else {
          form.submit();
        }
      });
    });
  }

  Drupal.behaviors.customConfigsUsersRegistrationValidation = {
    attach: function (context) {
      once('custom-configs-users-empresa-validation', 'form[data-drupal-selector="custom-configs-users-empresa-registration-form"]', context).forEach(function (form) {
        initEmpresaValidation(form);
      });

      once('custom-configs-users-candidato-validation', 'form[data-drupal-selector="custom-configs-users-candidato-registration-form"]', context).forEach(function (form) {
        initCandidatoValidation(form);
      });

      var candidatoForm = document.querySelector('form[data-drupal-selector="custom-configs-users-candidato-registration-form"]');
      if (candidatoForm && typeof candidatoForm.candidatoBindRequired === 'function') {
        candidatoForm.candidatoBindRequired();
      }
    }
  };
})(Drupal, once);
