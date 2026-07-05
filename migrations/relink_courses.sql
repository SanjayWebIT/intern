-- Link all existing courses to the first category (Web Development) to avoid empty categories after reset
UPDATE courses SET category_id = 1;
