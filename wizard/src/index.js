/**
 * CK Newsletter — Wizard Steps Entry Point
 *
 * Registers all Newsletter wizard step components on window.ckWizardSteps
 * so the Core wizard shell can render them.
 *
 * @package CKNewsletter
 */

import StepPlatform from './steps/StepPlatform';
import StepApiKey from './steps/StepApiKey';
import StepSelectList from './steps/StepSelectList';
import StepFormSetup from './steps/StepFormSetup';
import StepArchivePage from './steps/StepArchivePage';
import StepDone from './steps/StepDone';

window.ckWizardSteps = window.ckWizardSteps || {};

window.ckWizardSteps['platform'] = StepPlatform;
window.ckWizardSteps['api-key'] = StepApiKey;
window.ckWizardSteps['select-list'] = StepSelectList;
window.ckWizardSteps['form-setup'] = StepFormSetup;
window.ckWizardSteps['archive-page'] = StepArchivePage;
window.ckWizardSteps['done'] = StepDone;
