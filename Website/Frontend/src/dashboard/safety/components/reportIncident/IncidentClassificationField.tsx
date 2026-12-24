// CLS-05 / IC-12: the incident's type carries its classification, so the form shows it instead of
// asking for it. Only a type that carries none ("Other", or an old free-text type) asks.
import { Badge, Button, HStack, SimpleGrid, Text } from "@chakra-ui/react";
import { Controller, useWatch } from "react-hook-form";
import type { Control, UseFormSetValue } from "react-hook-form";
import { useTranslation } from "react-i18next";
import {
  BaseRadioCard,
  BaseRadioCardRoot,
} from "@/core/components/ui/cards/BaseRadioCard";
import BaseField from "@/core/components/ui/form/BaseField";
import type { IncidentFormValues } from "../../types/safety.types";
import {
  classificationMap,
  incidentTypeClassification,
} from "../../utils/saftey.constants";

interface Props {
  control: Control<IncidentFormValues>;
  setValue: UseFormSetValue<IncidentFormValues>;
  error?: string;
}

export default function IncidentClassificationField({ control, setValue, error }: Props) {
  const { t } = useTranslation("safety");
  const type = useWatch({ control, name: "type" });
  const classification = useWatch({ control, name: "classification_id" });

  if (!type) return null;

  const carried = incidentTypeClassification[type] ?? null;
  const name = (value: string | number) => t(`incidents.classifications.${value}`);

  if (carried !== null) {
    // An old incident may be saved with another classification: it stays until someone corrects it.
    const differs = !!classification && classification !== String(carried);
    return (
      <BaseField
        label={t("incidents.filters.classification")}
        helperText={
          differs
            ? t("report_incident.hints.classification_differs", { classification: name(carried) })
            : t("report_incident.hints.classification_from_type")
        }>
        <HStack>
          <Badge
            size="lg"
            px={3}
            py={1}
            colorPalette={classificationMap[Number(classification) || carried]?.color}>
            <Text>{name(classification || carried)}</Text>
          </Badge>
          {differs && (
            <Button
              type="button"
              size="xs"
              variant="outline"
              onClick={() =>
                setValue("classification_id", String(carried), { shouldDirty: true })
              }>
              {t("report_incident.actions.correct_classification")}
            </Button>
          )}
        </HStack>
      </BaseField>
    );
  }

  return (
    <BaseField label={t("incidents.filters.classification") + "*"} error={error}>
      <Controller
        control={control}
        name="classification_id"
        rules={{ required: t("report_incident.errors.classification_required") }}
        render={({ field }) => (
          <BaseRadioCardRoot
            value={field.value}
            onValueChange={(e: any) => field.onChange(e.value)}
            w="full">
            <SimpleGrid columns={{ base: 2, md: 4 }} gap={3}>
              {Object.keys(classificationMap).map((value) => (
                <BaseRadioCard key={value} value={value} label={name(value)} />
              ))}
            </SimpleGrid>
          </BaseRadioCardRoot>
        )}
      />
    </BaseField>
  );
}
