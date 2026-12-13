// V7 / CAFM Industrial (S5): a machine's running-hours counter on the asset details page.
// A unit or component shows its machine's counter. Recording needs asset_meters.record; a replaced
// counter can be recorded by staff only, with a reason (the backend checks both).
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Badge, Box, Button, Checkbox, HStack, Heading, Input, Table, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuGauge } from "react-icons/lu";
import { Link } from "react-router";
import { useGetMeterReadings, useRecordMeterReading } from "./meterReadings.hooks";
import {
  STAFF_ROLES,
  STATE_COLOR,
  type PpmState,
  formatDate,
  formatHours,
  intervalText,
  nameOf,
} from "./industrialFormat";

export function ProgressBar({ progress, state }: { progress: number | null; state: PpmState }) {
  const width = Math.min(100, Math.max(0, (progress ?? 0) * 100));
  return (
    <Box w="full" h="6px" bg="gray.100" rounded="full" overflow="hidden">
      <Box h="full" w={`${width}%`} bg={`${STATE_COLOR[state]}.500`} />
    </Box>
  );
}

export default function MachineCounterCard({ assetId, isIndustrial }: { assetId: number | string; isIndustrial: boolean }) {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { checkPermission } = usePermissions();
  const { user } = useAuth();
  const canRecord = checkPermission("asset_meters.record");
  const isStaff = STAFF_ROLES.includes(String(user?.data?.role ?? ""));

  const { data, isLoading } = useGetMeterReadings(assetId, isIndustrial);
  const info = data?.data?.data;
  const record = useRecordMeterReading();

  const [open, setOpen] = useState(false);
  const [reading, setReading] = useState("");
  const [note, setNote] = useState("");
  const [replaced, setReplaced] = useState(false);
  const [showAll, setShowAll] = useState(false);

  if (!isIndustrial || isLoading || !info) return null;

  const isOwnCounter = String(info.machine.id) === String(assetId);
  const value = Number(reading);
  const valid = reading.trim() !== "" && value >= 0 && (!replaced || note.trim() !== "");
  const save = () => {
    if (!valid) return;
    record.mutate(
      { assetId: info.machine.id, reading: value, note: note.trim() || null, meter_replaced: replaced || undefined },
      { onSuccess: () => { setOpen(false); setReading(""); setNote(""); setReplaced(false); } },
    );
  };
  const readings = showAll ? info.readings : info.readings.slice(0, 5);

  return (
    <BaseCard>
      <VStack alignItems="stretch" gap={4}>
        <HStack justify="space-between" flexWrap="wrap" gap={2}>
          <HStack gap={2}>
            <LuGauge />
            <Heading size="md">{t("industrial.counter.title")}</Heading>
          </HStack>
          {canRecord && !open && (
            <Button size="sm" colorPalette="brand" onClick={() => setOpen(true)}>{t("industrial.counter.record")}</Button>
          )}
        </HStack>

        {!isOwnCounter && (
          <Text fontSize="sm" color="gray.600">
            {t("industrial.counter.uses_machine")}{" "}
            <Link to={`/assets/${info.machine.id}`}><Text as="span" color="brand.600" fontWeight="medium">
              {nameOf(info.machine.name, lang)} ⟶ {info.machine.serial_number}
            </Text></Link>
          </Text>
        )}

        <HStack gap={8} flexWrap="wrap">
          <Box>
            <Text fontSize="xs" color="gray.500">{t("industrial.counter.current")}</Text>
            <Text fontSize="2xl" fontWeight="bold">{info.current_hours !== null ? `${formatHours(info.current_hours)} h` : "—"}</Text>
          </Box>
          <Box>
            <Text fontSize="xs" color="gray.500">{t("industrial.counter.last_read")}</Text>
            <Text fontWeight="medium">{formatDate(info.readings[0]?.read_at)}</Text>
          </Box>
          <Box>
            <Text fontSize="xs" color="gray.500">{t("industrial.counter.per_day")}</Text>
            <Text fontWeight="medium">{info.hours_per_day !== null ? `${formatHours(info.hours_per_day)} h` : "—"}</Text>
          </Box>
        </HStack>

        {open && (
          <VStack alignItems="stretch" gap={2} p={3} borderWidth="1px" rounded="md">
            <HStack gap={2} flexWrap="wrap">
              <Input size="sm" maxW="180px" type="number" min={0} step="0.1" autoFocus
                placeholder={t("industrial.counter.reading_placeholder")} value={reading} onChange={(e) => setReading(e.target.value)} />
              <Input size="sm" flex="1" minW="200px" placeholder={replaced ? t("industrial.counter.replaced_reason") : t("industrial.counter.note")}
                value={note} onChange={(e) => setNote(e.target.value)} />
            </HStack>
            {isStaff && (
              <Checkbox.Root size="sm" checked={replaced} onCheckedChange={(e) => setReplaced(!!e.checked)}>
                <Checkbox.HiddenInput />
                <Checkbox.Control />
                <Checkbox.Label>{t("industrial.counter.replaced")}</Checkbox.Label>
              </Checkbox.Root>
            )}
            <HStack justify="end" gap={2}>
              <Button size="sm" variant="ghost" onClick={() => setOpen(false)}>{t("industrial.parts.cancel_form")}</Button>
              <Button size="sm" colorPalette="brand" disabled={!valid} loading={record.isPending} onClick={save}>{t("industrial.parts.save")}</Button>
            </HStack>
          </VStack>
        )}

        {info.plans.length > 0 && (
          <VStack alignItems="stretch" gap={2}>
            <Text fontWeight="semibold" fontSize="sm">{t("industrial.counter.plans")}</Text>
            <Table.ScrollArea>
              <Table.Root size="sm" variant="outline">
                <Table.Header>
                  <Table.Row>
                    <Table.ColumnHeader>{t("industrial.counter.plan")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("industrial.counter.every")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("industrial.counter.last_done")}</Table.ColumnHeader>
                    <Table.ColumnHeader minW="160px">{t("industrial.counter.next_due")}</Table.ColumnHeader>
                    <Table.ColumnHeader>{t("industrial.counter.open_ppm")}</Table.ColumnHeader>
                  </Table.Row>
                </Table.Header>
                <Table.Body>
                  {info.plans.map((p) => (
                    <Table.Row key={p.schedule_id}>
                      <Table.Cell>
                        <Link to={`/ppms/${p.plan.id}`}><Text fontWeight="medium" color="brand.600">{p.plan.plan_number}</Text></Link>
                        <Text fontSize="xs" color="gray.500">
                          {nameOf(p.plan.name, lang)}{p.asset.id !== info.machine.id ? ` · ${nameOf(p.asset.name, lang)}` : ""}
                        </Text>
                      </Table.Cell>
                      <Table.Cell fontSize="sm">{intervalText(t, p)}</Table.Cell>
                      <Table.Cell fontSize="sm">
                        {formatDate(p.last_done_at)}
                        {p.last_done_hours !== null && <Text fontSize="xs" color="gray.500">{formatHours(p.last_done_hours)} h</Text>}
                      </Table.Cell>
                      <Table.Cell>
                        <VStack alignItems="stretch" gap={1}>
                          <HStack justify="space-between" gap={2}>
                            <Text fontSize="sm">
                              {[p.due_hours !== null ? `${formatHours(p.due_hours)} h` : null, p.due_date ? formatDate(p.due_date) : null]
                                .filter(Boolean).join(t("industrial.schedule.or"))}
                            </Text>
                            <Badge size="sm" colorPalette={STATE_COLOR[p.state as PpmState]}>{t(`industrial.counter.states.${p.state}`)}</Badge>
                          </HStack>
                          <ProgressBar progress={p.progress} state={p.state as PpmState} />
                          {p.hours_left !== null && p.hours_left > 0 && (
                            <Text fontSize="xs" color="gray.500">
                              {t("industrial.counter.hours_left", { value: formatHours(p.hours_left), interpolation: { escapeValue: false } })}
                              {p.estimated_due_date ? ` · ${t("industrial.counter.around", { date: formatDate(p.estimated_due_date), interpolation: { escapeValue: false } })}` : ""}
                            </Text>
                          )}
                        </VStack>
                      </Table.Cell>
                      <Table.Cell>
                        {p.open_work_order ? (
                          <Link to={`/open-ppms/${p.open_work_order.id}`}>
                            <Text fontSize="sm" color="brand.600">{p.open_work_order.wo_number}</Text>
                          </Link>
                        ) : "—"}
                      </Table.Cell>
                    </Table.Row>
                  ))}
                </Table.Body>
              </Table.Root>
            </Table.ScrollArea>
          </VStack>
        )}

        <VStack alignItems="stretch" gap={2}>
          <Text fontWeight="semibold" fontSize="sm">{t("industrial.counter.history")}</Text>
          {info.readings.length === 0 ? (
            <Text color="gray.500" fontSize="sm">{t("industrial.meter.none_yet")}</Text>
          ) : (
            <Table.Root size="sm" variant="outline">
              <Table.Body>
                {readings.map((r) => (
                  <Table.Row key={r.id}>
                    <Table.Cell fontWeight="medium" whiteSpace="nowrap">{formatHours(r.reading)} h</Table.Cell>
                    <Table.Cell fontSize="sm" whiteSpace="nowrap">{new Date(r.read_at).toLocaleString()}</Table.Cell>
                    <Table.Cell fontSize="sm">
                      <Badge size="sm" colorPalette={r.source === 4 ? "orange" : "gray"}>{t(`industrial.counter.sources.${r.source}`)}</Badge>
                      {r.work_order ? ` ${r.work_order.wo_number}` : ""}
                    </Table.Cell>
                    <Table.Cell fontSize="sm" color="gray.600">{[r.recorded_by?.name, r.note].filter(Boolean).join(" · ")}</Table.Cell>
                  </Table.Row>
                ))}
              </Table.Body>
            </Table.Root>
          )}
          {info.readings.length > 5 && (
            <Button size="xs" variant="ghost" alignSelf="start" onClick={() => setShowAll(!showAll)}>
              {showAll ? t("industrial.counter.show_less") : t("industrial.counter.show_all", { count: info.readings.length })}
            </Button>
          )}
        </VStack>
      </VStack>
    </BaseCard>
  );
}
