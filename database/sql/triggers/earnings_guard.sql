-- Pozycje rozliczeń są niezmienialne (poprawka = nowa pozycja z corrects_id),
-- a do zamkniętego miesiąca nie da się nic dopisać. Używane przez migrację create_finance_tables.
CREATE OR REPLACE FUNCTION earnings_guard() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP IN ('UPDATE', 'DELETE', 'TRUNCATE') THEN
        RAISE EXCEPTION 'earnings are immutable; add a correcting entry instead'
            USING ERRCODE = 'insufficient_privilege';
    END IF;
    IF EXISTS (SELECT 1 FROM settlement_months m WHERE m.period = NEW.period AND m.status = 'closed') THEN
        RAISE EXCEPTION 'settlement month % is closed', NEW.period
            USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS earnings_guard_trg ON earnings;
CREATE TRIGGER earnings_guard_trg
    BEFORE INSERT OR UPDATE OR DELETE ON earnings
    FOR EACH ROW EXECUTE FUNCTION earnings_guard();

DROP TRIGGER IF EXISTS earnings_no_truncate ON earnings;
CREATE TRIGGER earnings_no_truncate
    BEFORE TRUNCATE ON earnings
    FOR EACH STATEMENT EXECUTE FUNCTION earnings_guard();
