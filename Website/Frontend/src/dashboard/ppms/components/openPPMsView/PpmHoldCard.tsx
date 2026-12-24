import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Badge, Button, HStack, Input, Text, Textarea, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router";
import { usePpmHoldAction } from "../../hooks/ppmsMutations";
import { useGetOpenPPM } from "../../hooks/ppmsQueries";
import type { PpmHoldState } from "../../types/ppms.types";
import {
  approvalNeedsNewEnd,
  formatHoldTime,
  formatMinutes,
  holdNeedsDecision,
  holdTimeBounds,
  localToIso,
} from "../../utils/ppmHold";

type Mode = "approve" | "reject" | "extend" | "approve_extension" | "reject_extension";

const STATE_COLOR: Record<PpmHoldState, string> = {
  waiting_for_approval: "orange",
  frozen: "purple",
  time_passed: "red",
  ended: "gray",
};

/** The open hold on a PPM, with the supervisor's decisions and the request for more time (CC-23). */
export default function PpmHoldCard() {
  const { t, i18n } = useTranslation("ppms");
  const { id } = useParams();
  const { checkPermission } = usePermissions();
  const { data } = useGetOpenPPM(Number(id));
  const ppm = data?.data?.data;
  const hold = ppm?.current_hold;
  const { mutate, isPending } = usePpmHoldAction(Number(id));
  const [mode, setMode] = useState<Mode | null>(null);
  const [note, setNote] = useState("");
  const [until, setUntil] = useState("");
  const [error, setError] = useState<string | null>(null);

  if (!hold) return null;

  const lang = i18n.language === "ar" ? "ar" : "en";
  const canDecide = !!ppm?.can_decide_hold;
  const canExecute = checkPermission("work_orders.execute");
  const undecided = holdNeedsDecision(hold);
  const needsNewEnd = approvalNeedsNewEnd(hold);
  const extensionPending = !!hold.extension_until;
  const bounds = holdTimeBounds();

  const close = () => {
    setMode(null);
    setNote("");
    setUntil("");
    setError(null);
  };

  const submit = () => {
    const needsNote = mode === "reject" || mode === "reject_extension" || mode === "extend";
    if (needsNote && !note.trim()) return setError(t("hold.note_required"));
    if (mode === "extend" && !until) return setError(t("hold.dialog.expected_until_required"));
    // No expected end (older app), or it passed: the approval gives a new one.
    if (mode === "approve" && needsNewEnd && !until) return setError(t("hold.dialog.expected_until_required"));

    const trimmed = note.trim() || undefined;
    const done = { onSuccess: close };
    if (mode === "approve") {
      mutate({ action: "decide", data: { approve: true, note: trimmed, expected_until: until ? localToIso(until) : undefined } }, done);
    } else if (mode === "reject") {
      mutate({ action: "decide", data: { approve: false, note: trimmed } }, done);
    } else if (mode === "extend") {
      mutate({ action: "extend", data: { expected_until: localToIso(until), note: note.trim() } }, done);
    } else if (mode === "approve_extension" || mode === "reject_extension") {
      mutate({ action: "decide_extension", data: { approve: mode === "approve_extension", note: trimmed } }, done);
    }
  };

  const rows: [string, string][] = [
    [t("hold.card.reason"), hold.reason_label?.[lang] ?? hold.reason],
    [t("hold.card.expected_until"), formatHoldTime(hold.expected_until)],
  ];
  if (hold.remarks) rows.push([t("hold.card.remarks"), hold.remarks]);
  if (hold.frozen_since) rows.push([t("hold.card.frozen_since"), formatHoldTime(hold.frozen_since)]);
  if (hold.lapsed_at) rows.push([t("hold.card.lapsed_at"), formatHoldTime(hold.lapsed_at)]);
  if (extensionPending) rows.push([t("hold.card.extension_until"), formatHoldTime(hold.extension_until)]);
  if (ppm?.ppm_due_shift_minutes) rows.push([t("hold.card.shifted"), formatMinutes(ppm.ppm_due_shift_minutes)]);

  return (
    <BaseCard title={t("hold.card.title")} rounded="xl">
      <VStack align="stretch" gap={3} pt={3}>
        <HStack>
          <Badge colorPalette={STATE_COLOR[hold.state]} size="md">
            {t(`hold.states.${hold.state}`)}
          </Badge>
        </HStack>
        <Text fontSize="sm" color="gray.600">
          {t(`hold.explain.${hold.state}`)}
        </Text>

        {rows.map(([label, value]) => (
          <VStack key={label} align="start" gap={0}>
            <Text fontSize="xs" color="gray.500" fontWeight="semibold">
              {label}
            </Text>
            <Text fontSize="sm">{value}</Text>
          </VStack>
        ))}

        {canDecide && undecided && (
          <HStack>
            <Button size="sm" colorPalette="green" onClick={() => setMode("approve")}>
              {t("hold.actions.approve")}
            </Button>
            <Button size="sm" variant="outline" colorPalette="red" onClick={() => setMode("reject")}>
              {t("hold.actions.reject")}
            </Button>
          </HStack>
        )}

        {canDecide && extensionPending && (
          <HStack>
            <Button size="sm" colorPalette="green" onClick={() => setMode("approve_extension")}>
              {t("hold.actions.approve_extension")}
            </Button>
            <Button size="sm" variant="outline" colorPalette="red" onClick={() => setMode("reject_extension")}>
              {t("hold.actions.reject_extension")}
            </Button>
          </HStack>
        )}

        {canExecute && !extensionPending && (
          <Button size="sm" variant="outline" onClick={() => setMode("extend")}>
            {t("hold.actions.extend")}
          </Button>
        )}
      </VStack>

      <BaseDialog open={mode !== null} title={mode ? t(`hold.actions.${mode}`) : ""} onOpenChange={close} size="sm">
        <VStack align="stretch" gap={4}>
          {(mode === "extend" || (mode === "approve" && needsNewEnd)) && (
            <BaseField label={t("hold.dialog.expected_until")} required>
              <Input
                type="datetime-local"
                min={bounds.min}
                max={bounds.max}
                value={until}
                onChange={(e) => setUntil(e.target.value)}
              />
            </BaseField>
          )}
          <BaseField label={t("hold.note")} required={mode === "reject" || mode === "reject_extension" || mode === "extend"}>
            <Textarea value={note} onChange={(e) => setNote(e.target.value)} resize="vertical" minH="80px" />
          </BaseField>
          {error && (
            <Text fontSize="sm" color="red.500">
              {error}
            </Text>
          )}
          <HStack justify="flex-end">
            <Button variant="outline" onClick={close}>
              {t("hold.cancel")}
            </Button>
            <Button colorPalette="brand" loading={isPending} onClick={submit}>
              {t("hold.confirm")}
            </Button>
          </HStack>
        </VStack>
      </BaseDialog>
    </BaseCard>
  );
}
