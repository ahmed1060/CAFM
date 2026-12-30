// V7 / CAFM Industrial (S5): one production line at a glance, and its readings round.
// /production-lines/:id. The machines in line order, each with its status, counter, most urgent PPM
// and open work. "Readings round" (asset_meters.record) puts an input on every machine and saves
// them together; each machine's result is shown on its row (POST /meter-readings/round).
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import NotFound from "@/core/components/ui/NotFound";
import PageHeader from "@/core/components/layout/pages/PageHeader";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Badge, Box, Button, Container, HStack, Input, SimpleGrid, Table, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuClipboardList } from "react-icons/lu";
import { Link, useParams } from "react-router";
import AssetsStatus from "../components/AssetsStatus";
import { ProgressBar } from "./MachineCounterCard";
import { STATE_COLOR, type PpmState, formatDate, formatHours, hoursText, intervalText, nameOf } from "./industrialFormat";
import { useGetLineStatus, useRecordRound } from "./meterReadings.hooks";

type RowResult = { ok: boolean; error?: string };

function Stat({ label, value, color }: { label: string; value: number; color?: string }) {
  return (
    <BaseCard>
      <Text fontSize="xs" color="gray.500">{label}</Text>
      <Text fontSize="2xl" fontWeight="bold" color={value > 0 && color ? `${color}.600` : undefined}>{value}</Text>
    </BaseCard>
  );
}

export default function LineDashboard() {
  const { id } = useParams();
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { checkPermission } = usePermissions();
  const canRecord = checkPermission("asset_meters.record");

  const { data, isLoading } = useGetLineStatus(id);
  const info = data?.data?.data;
  const round = useRecordRound();

  const [roundMode, setRoundMode] = useState(false);
  const [values, setValues] = useState<Record<number, string>>({});
  const [results, setResults] = useState<Record<number, RowResult>>({});

  if (isLoading) return <BaseLoader h="100vh" size="lg" />;
  if (!info) return <NotFound />;

  const entered = Object.entries(values).filter(([, v]) => v.trim() !== "" && Number(v) >= 0);
  const saveRound = () => {
    if (entered.length === 0) return;
    round.mutate(
      { readings: entered.map(([assetId, v]) => ({ asset_id: Number(assetId), reading: Number(v) })) },
      {
        onSuccess: (res) => {
          const next: Record<number, RowResult> = {};
          for (const row of res.data.data) next[row.asset_id] = { ok: row.ok, error: row.error };
          setResults(next);
          setValues((old) => Object.fromEntries(Object.entries(old).filter(([k]) => !next[Number(k)]?.ok)));
        },
      },
    );
  };
  const lineName = `${nameOf(info.line.name, lang)}${info.line.code ? ` (${info.line.code})` : ""}`;

  return (
    <Container>
      <PageHeader
        backButtonLabel={t("industrial.lineboard.back")}
        backButtonTo={info.line.site ? `/sites/${info.line.site.id}` : "/assets"}
        title={lineName}
        description={info.line.site ? nameOf(info.line.site.name, lang) : ""}
        rightSlot={
          canRecord ? (
            roundMode ? (
              <HStack>
                <Button variant="ghost" onClick={() => { setRoundMode(false); setValues({}); setResults({}); }}>
                  {t("industrial.parts.cancel_form")}
                </Button>
                <Button colorPalette="brand" disabled={entered.length === 0} loading={round.isPending} onClick={saveRound}>
                  {t("industrial.lineboard.save_round", { count: entered.length })}
                </Button>
              </HStack>
            ) : (
              <Button colorPalette="brand" onClick={() => setRoundMode(true)}>
                <LuClipboardList /> {t("industrial.lineboard.round")}
              </Button>
            )
          ) : <Box />
        }
      />

      <SimpleGrid columns={{ base: 2, md: 3, lg: 6 }} gap={3} pt={4}>
        <Stat label={t("industrial.lineboard.machines")} value={info.totals.machines} />
        <Stat label={t("industrial.lineboard.due")} value={info.totals.due} color="red" />
        <Stat label={t("industrial.lineboard.due_soon")} value={info.totals.due_soon} color="orange" />
        <Stat label={t("industrial.lineboard.under_maintenance")} value={info.totals.under_maintenance} color="orange" />
        <Stat label={t("industrial.lineboard.open_ppm")} value={info.totals.open_ppm} color="blue" />
        <Stat label={t("industrial.lineboard.open_corrective")} value={info.totals.open_corrective} color="blue" />
      </SimpleGrid>

      <BaseCard mt={4}>
        {roundMode && (
          <Text fontSize="sm" color="gray.600" pb={3}>{t("industrial.lineboard.round_help")}</Text>
        )}
        {info.machines.length === 0 ? (
          <Text color="gray.500" textAlign="center" py={6}>{t("industrial.lineboard.no_machines")}</Text>
        ) : (
          <Table.ScrollArea>
            <Table.Root size="sm" variant="outline">
              <Table.Header>
                <Table.Row>
                  <Table.ColumnHeader>#</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.lineboard.machine")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.lineboard.status")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.counter.current")}</Table.ColumnHeader>
                  {roundMode && <Table.ColumnHeader minW="150px">{t("industrial.lineboard.new_reading")}</Table.ColumnHeader>}
                  <Table.ColumnHeader minW="220px">{t("industrial.lineboard.next_ppm")}</Table.ColumnHeader>
                  <Table.ColumnHeader>{t("industrial.lineboard.open_work")}</Table.ColumnHeader>
                </Table.Row>
              </Table.Header>
              <Table.Body>
                {info.machines.map((m) => {
                  const p = m.next_ppm;
                  const result = results[m.id];
                  return (
                    <Table.Row key={m.id}>
                      <Table.Cell color="gray.500">{m.line_position ?? "—"}</Table.Cell>
                      <Table.Cell>
                        <Link to={`/assets/${m.id}`}>
                          <Text fontWeight="medium" color="brand.700">{nameOf(m.name, lang)}</Text>
                        </Link>
                        <Text fontSize="xs" color="gray.500">
                          {[m.serial_number, m.line_area, m.criticality ? t("industrial.lineboard.criticality", { value: m.criticality }) : null]
                            .filter(Boolean).join(" · ")}
                        </Text>
                      </Table.Cell>
                      <Table.Cell>{m.status ? <AssetsStatus status={m.status} /> : "—"}</Table.Cell>
                      <Table.Cell whiteSpace="nowrap">
                        <Text fontWeight="medium">{m.current_hours !== null ? hoursText(t, m.current_hours) : "—"}</Text>
                        <Text fontSize="xs" color="gray.500">{formatDate(m.last_read_at)}</Text>
                      </Table.Cell>
                      {roundMode && (
                        <Table.Cell whiteSpace="normal" minW="200px">
                          <VStack alignItems="stretch" gap={1}>
                            <Input size="sm" type="number" min={0} step="0.1"
                              placeholder={m.current_hours !== null ? String(m.current_hours) : ""}
                              value={values[m.id] ?? ""}
                              onChange={(e) => setValues({ ...values, [m.id]: e.target.value })} />
                            {result && (
                              <Text fontSize="xs" color={result.ok ? "green.600" : "red.600"}>
                                {result.ok ? t("industrial.lineboard.saved") : result.error}
                              </Text>
                            )}
                          </VStack>
                        </Table.Cell>
                      )}
                      <Table.Cell>
                        {p ? (
                          <VStack alignItems="stretch" gap={1}>
                            <HStack justify="space-between" gap={2}>
                              <Text fontSize="sm"><bdi>{p.plan.plan_number}</bdi> · <bdi>{intervalText(t, p)}</bdi></Text>
                              <Badge size="sm" colorPalette={STATE_COLOR[p.state as PpmState]}>{t(`industrial.counter.states.${p.state}`)}</Badge>
                            </HStack>
                            <ProgressBar progress={p.progress} state={p.state as PpmState} />
                            <Text fontSize="xs" color="gray.500">
                              {p.hours_left !== null && p.hours_left > 0
                                ? t("industrial.counter.hours_left", { value: formatHours(p.hours_left), interpolation: { escapeValue: false } })
                                : p.due_date ? t("industrial.lineboard.due_on", { date: formatDate(p.due_date), interpolation: { escapeValue: false } }) : ""}
                              {p.estimated_due_date && p.state !== "due" ? ` · ${t("industrial.counter.around", { date: formatDate(p.estimated_due_date), interpolation: { escapeValue: false } })}` : ""}
                            </Text>
                          </VStack>
                        ) : (
                          <Text fontSize="sm" color="gray.500">{t("industrial.lineboard.no_plan")}</Text>
                        )}
                      </Table.Cell>
                      <Table.Cell whiteSpace="nowrap" fontSize="sm">
                        {t("industrial.lineboard.open_counts", { ppm: m.open_ppm, corrective: m.open_corrective })}
                      </Table.Cell>
                    </Table.Row>
                  );
                })}
              </Table.Body>
            </Table.Root>
          </Table.ScrollArea>
        )}
      </BaseCard>
    </Container>
  );
}
