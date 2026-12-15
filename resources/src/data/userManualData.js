import { expensesManual } from './manual/expenses.js';
import { salesPosManual } from './manual/salesPos.js';
import { productsInventoryManual } from './manual/productsInventory.js';
import { purchasesManual } from './manual/purchases.js';
import { ecommerceCmsManual } from './manual/ecommerceCms.js';
import { hrmManual } from './manual/hrm.js';
import { serviceAssetsManual } from './manual/serviceAssets.js';
import { accountingPeopleSettingsManual } from './manual/accountingPeopleSettings.js';

/**
 * Modular Customer User Manual Registry
 *
 * All modules are stored separately under resources/src/data/manual/*
 * so any new feature or menu can be added/updated cleanly.
 */
export const USER_MANUAL_SECTIONS = [
  salesPosManual,
  productsInventoryManual,
  purchasesManual,
  ecommerceCmsManual,
  expensesManual,
  hrmManual,
  serviceAssetsManual,
  accountingPeopleSettingsManual,
];
