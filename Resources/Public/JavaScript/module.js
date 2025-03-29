'use strict';

import '@typo3/backend/form-engine.js';
import FormEngineValidation from '@typo3/backend/form-engine-validation.js'
import '@typo3/backend/form-engine/element/datetime-element.js';
import '@typo3/backend/input/clearable.js';

document.querySelectorAll('.module .t3js-clearable').forEach(el => el.clearable());
FormEngineValidation.initialize(document.querySelector('form[name="filter"]'));
