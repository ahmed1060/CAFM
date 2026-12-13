// V7 / CAFM Industrial (S2): the machine on a request's details page. Staff with
// corrective_requests.edit can correct it until the request is closed (decision M1);
// PUT /api/v1/corrective-work-orders/{id}/machine, written to the system log by the backend.
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { usePermissions } from "@/core/hooks/usePermissions";
import Axios from "@/core/api/API";
import { Button, HStack, Input, Text, VStack } from "@chakra-ui/react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { assetOptionLabel, useGetAssetOptions } from "./assetOptions.hooks";

const CLOSED = 8; // WorkOrderStatusEnum::CLOSED

interface Props {
  requestId: string | number;
  siteId?: number | null;
  status?: number | null;
  asset?: { id: number; serial_number?: string; name?: { en: string; ar: string } } | null;
  machineSource?: number | null;
  machineNote?: string | null;
}

export default function RequestMachineRow({ requestId, siteId, status, asset, machineSource, machineNote }: Props) {
  const { t, i18n } = useTranslation(["requests", "assets"]);
  const lang = (i18n.language || "en") as "en" | "ar";
  const { checkPermission } = usePermissions();
  const canCorrect = checkPermission("corrective_requests.edit") && status !== CLOSED;

  const [editing, setEditing] = useState(false);
  const [chosen, setChosen] = useState<string>(asset?.id ? String(asset.id) : "");
  const [note, setNote] = useState("");
  const { data, isLoading } = useGetAssetOptions(siteId, editing && !!siteId);
  const options = (data?.data?.data ?? []).map((a) => ({
    label: assetOptionLabel(a, lang),
    value: String(a.id),
  }));

  const queryClient = useQueryClient();
  const save = useMutation({
    mutationFn: (assetId: number | null) =>
      Axios.put(`/v1/corrective-work-orders/${requestId}/machine`, {
        asset_id: assetId,
        machine_note: note || undefined,
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["corrective-request"] });
      queryClient.invalidateQueries({ queryKey: ["corrective-requests"] });
      setEditing(false);
    },
  });

  const current = asset?.name
    ? `${asset.name[lang] || asset.name.en}${asset.serial_number ? ` ⟶ ${asset.serial_number}` : ""}`
    : "- - -";

  return (
    <VStack alignItems="stretch" gap="2">
      <HStack justify="space-between">
        <Text fontSize="sm" color="gray.500">
          {t("requests:corrective.create.form.asset")}:
        </Text>
        <HStack gap="2">
          <Text fontSize="sm" fontWeight="medium">
            {current}
          </Text>
          {canCorrect && !editing && (
            <Button size="2xs" variant="outline" onClick={() => setEditing(true)}>
              {t("assets:industrial.change_machine")}
            </Button>
          )}
        </HStack>
      </HStack>
      {!editing && asset && machineSource && (
        <Text fontSize="xs" color="gray.500" textAlign="end">
          {machineSource === 1
            ? t("assets:industrial.machine_scanned")
            : t("assets:industrial.machine_picked")}
          {machineNote ? ` · ${machineNote}` : ""}
        </Text>
      )}
      {editing && (
        <HStack alignItems="center">
          <BaseSelect
            loading={isLoading}
            options={[{ label: t("assets:industrial.no_machine"), value: "" }, ...options]}
            placeholder={t("requests:corrective.create.form.placeholders.select_asset")}
            w="full"
            value={chosen ? [chosen] : []}
            onValueChange={(e) => setChosen(e.value[0] ?? "")}
          />
          <Input size="sm" maxW="40%" placeholder={t("assets:industrial.machine_note_placeholder")}
            value={note} onChange={(e) => setNote(e.target.value)} />
          <Button size="xs" colorPalette="green" loading={save.isPending}
            onClick={() => save.mutate(chosen ? Number(chosen) : null)}>
            {t("assets:industrial.save")}
          </Button>
          <Button size="xs" variant="ghost" onClick={() => setEditing(false)}>
            {t("assets:industrial.cancel")}
          </Button>
        </HStack>
      )}
    </VStack>
  );
}
