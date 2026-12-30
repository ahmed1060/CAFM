import { useForm, Controller } from "react-hook-form";
import { useTranslation } from "react-i18next";
import {
  VStack,
  SimpleGrid,
  Input,
  Textarea,
  Box,
  Alert,
  Skeleton,
} from "@chakra-ui/react";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import {
  useReportIncident,
  useUpdateIncident,
} from "../../hooks/safetyMutations";
import { useGetIncidentDetails } from "../../hooks/safetyQueries";
import {
  BaseRadioCard,
  BaseRadioCardRoot,
} from "@/core/components/ui/cards/BaseRadioCard";
import { BaseCheckboxCard } from "@/core/components/ui/cards/BaseCheckboxCard";
import BaseTagInput from "@/core/components/ui/form/BaseTagInput";
import { FiAlertCircle } from "react-icons/fi";
import { useEffect } from "react";
import BaseMultipleImageUpload from "@/core/components/ui/form/BaseMultipleImageUpload";
import type { IncidentFormValues } from "../../types/safety.types";
import {
  incidentTypeClassification,
  incidentTypeKey,
  incidentTypeOptions,
} from "../../utils/saftey.constants";
import IncidentClassificationField from "./IncidentClassificationField";
import IncidentLinkFields from "./IncidentLinkFields";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";
import { usePermissions } from "@/core/hooks/usePermissions";
import { serverClock } from "@/core/utils/dateTime";

interface IncidentFormProps {
  onSuccess?: () => void;
  formId?: string;
  id?: string;
  showStatus?: boolean;
}

export default function IncidentForm({
  onSuccess,
  formId,
  id,
  showStatus,
}: IncidentFormProps) {
  const { t, i18n } = useTranslation("safety");
  const currentLang = i18n.language as "en" | "ar";
  const { checkPermission } = usePermissions();
  const isEdit = !!id;
  const shouldShowStatus = showStatus ?? isEdit;

  const { data: incidentData, isLoading: isLoadingIncident } =
    useGetIncidentDetails(id!);

  const { mutate: reportIncident, isPending: isReporting } =
    useReportIncident();
  const { mutate: updateIncident, isPending: isUpdating } = useUpdateIncident(
    id!,
  );

  const isPending = isReporting || isUpdating;

  const {
    control,
    handleSubmit,
    reset,
    setValue,
    formState: { errors },
  } = useForm<IncidentFormValues>({
    defaultValues: {
      title: "",
      type: "",
      classification_id: "",
      severity: "",
      status: "1",
      description: "",
      site_id: "",
      asset_id: "",
      building_id: "",
      floor_id: "",
      specific_location: "",
      date: "",
      time: "",
      injured_affected_persons: [],
      witnesses: [],
      immediate_actions_taken: "",
      contributing_factors: [],
      additional_comments: "",
      media: [],
    },
  });

  // incident types: the server's list, plus the type an old incident was saved with
  const savedType = incidentData?.data?.data?.type;
  const typeOptions = useEnumOptions(incidentTypeOptions);
  const incidentTypes = [
    ...typeOptions,
    ...(savedType && !typeOptions.some(({ value }) => value === savedType)
      ? [{ value: savedType, label: savedType }]
      : []),
  ].map(({ value, label }) => {
    const key = incidentTypeKey(value);
    return { value, label: key ? t(key) : label };
  });

  // The type carries its classification; "Other" starts empty. Going back to the type the
  // incident was saved with brings its saved classification back.
  const onTypeChange = (type: string) => {
    const saved = incidentData?.data?.data;
    const classification =
      saved && type === saved.type ? saved.classification : incidentTypeClassification[type];
    setValue("classification_id", classification ? String(classification) : "", {
      shouldDirty: true,
    });
  };

  const severityLevels = [
    { value: "1", label: t("incidents.severities.1"), color: "green" },
    { value: "2", label: t("incidents.severities.2"), color: "yellow" },
    { value: "3", label: t("incidents.severities.3"), color: "orange" },
    { value: "4", label: t("incidents.severities.4"), color: "red" },
  ];

  const statusLevels = [
    {
      value: "1",
      label: t("incidents.statuses.1") || "Reported",
      color: "gray",
    },
    {
      value: "2",
      label: t("incidents.statuses.2") || "Investigating",
      color: "orange",
    },
    {
      value: "3",
      label: t("incidents.statuses.3") || "Resolved",
      color: "green",
    },
    {
      value: "4",
      label: t("incidents.statuses.4") || "Closed",
      color: "blue",
    },
  ];

  const contributingFactors = [
    {
      value: "Inadequate Training",
      label: t("report_incident.factors.inadequate_training"),
    },
    {
      value: "Unsafe Conditions",
      label: t("report_incident.factors.unsafe_conditions"),
    },
    {
      value: "Lack of PPE",
      label: t("report_incident.factors.lack_of_ppe"),
    },
    {
      value: "Communication Failure",
      label: t("report_incident.factors.communication_failure"),
    },
    {
      value: "Equipment Failure",
      label: t("report_incident.factors.equipment_failure"),
    },
    {
      value: "Procedural Violation",
      label: t("report_incident.factors.procedural_violation"),
    },
    {
      value: "Poor Visibility",
      label: t("report_incident.factors.poor_visibility"),
    },
    {
      value: "Time Pressure",
      label: t("report_incident.factors.time_pressure"),
    },
  ];

  useEffect(() => {
    if (isLoadingIncident) return;

    if (incidentData?.data?.data) {
      const incident = incidentData.data.data;
      const { date, time } = serverClock(incident.occurred_at);

      reset({
        title: incident.title,
        type: incident.type,
        classification_id: incident.classification
          ? String(incident.classification)
          : "",
        severity: incident.severity ? String(incident.severity) : "",
        status: incident.status ? String(incident.status) : "1",
        description: incident.description || "",
        site_id: incident.site_id ? String(incident.site_id) : "",
        asset_id: incident.asset_id ? String(incident.asset_id) : "",
        building_id: incident.building_id ? String(incident.building_id) : "",
        floor_id: incident.floor_id ? String(incident.floor_id) : "",
        specific_location: incident.specific_location || "",
        date: date,
        time: time?.slice(0, 5) || "",
        injured_affected_persons: incident.injured_affected_persons || [],
        witnesses: incident.witnesses || [],
        immediate_actions_taken: incident.immediate_actions_taken || "",
        contributing_factors: incident.contributing_factors || [],
        additional_comments: incident.additional_comments || "",
        media: incident.media
          ? incident.media.map((m: any) =>
              typeof m === "string" ? m : m.path || m.file_url || m,
            )
          : [],
      });
    }
  }, [incidentData, reset, isLoadingIncident]);
  const { data: sitesData, isLoading: isLoadingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const siteOptions =
    sitesData?.data?.data?.map((site: any) => ({
      label: site.name[currentLang],
      value: String(site.id),
    })) || [];

  const onSubmit = (data: IncidentFormValues) => {
    const payload = {
      site_id: Number(data.site_id),
      title: data.title,
      type: data.type,
      classification: Number(data.classification_id),
      severity: Number(data.severity),
      status: data.status
        ? Number(data.status)
        : isEdit
          ? (incidentData?.data?.data?.status ?? 1)
          : 1,
      description: data.description,
      asset_id: data.asset_id ? Number(data.asset_id) : null,
      building_id: data.building_id ? Number(data.building_id) : null,
      floor_id: data.floor_id ? Number(data.floor_id) : null,
      specific_location: data.specific_location,
      injured_affected_persons: data.injured_affected_persons,
      witnesses: data.witnesses,
      immediate_actions_taken: data.immediate_actions_taken,
      contributing_factors: data.contributing_factors,
      additional_comments: data.additional_comments,
      media: data.media,
      occurred_at: `${data.date} ${data.time}:00`,
    };

    if (isEdit) {
      // Photos already attached aren't sent again (each save duplicated them): only new
      // uploads, plus the ids of the photos removed here (P1-23, FRM-05).
      const original = (incidentData?.data?.data?.media ?? []).map((m: any) => ({
        id: typeof m === "object" && m ? m.id : undefined,
        value: typeof m === "string" ? m : m.path || m.file_url || m,
      }));
      const current = data.media ?? [];
      Object.assign(payload, {
        media: current.filter((v) => !original.some((o: any) => o.value === v)),
        removed_media_ids: original
          .filter((o: any) => o.id != null && !current.includes(o.value))
          .map((o: any) => o.id),
      });
    }

    if (isEdit) {
      updateIncident(payload, {
        onSuccess: () => {
          onSuccess?.();
        },
      });
    } else {
      reportIncident(payload, {
        onSuccess: () => {
          onSuccess?.();
        },
      });
    }
  };

  if (isEdit && isLoadingIncident) {
    return (
      <VStack gap={6} align="stretch">
        <Skeleton h="200px" />
        <Skeleton h="150px" />
        <Skeleton h="150px" />
      </VStack>
    );
  }

  return (
    <form id={formId} onSubmit={handleSubmit(onSubmit)}>
      <VStack
        gap={8}
        align="stretch"
        opacity={isPending ? 0.7 : 1}
        pointerEvents={isPending ? "none" : "auto"}>
        {!isEdit && (
          <Alert.Root status="error" variant="subtle" borderRadius="md">
            <Alert.Indicator>
              <FiAlertCircle />
            </Alert.Indicator>
            <Box>
              <Alert.Title>{t("report_incident.alert.title")}</Alert.Title>
              <Alert.Description>
                {t("report_incident.alert.description")}
              </Alert.Description>
            </Box>
          </Alert.Root>
        )}

        {/* incident details */}
        <BaseCard title={t("report_incident.sections.details")}>
          <VStack gap={6} align="stretch">
            {/* title */}
            <BaseField
              label={t("report_incident.fields.title") + "*"}
              error={errors.title?.message}>
              <Controller
                control={control}
                name="title"
                rules={{ required: t("report_incident.errors.title_required") }}
                render={({ field }) => (
                  <Input
                    placeholder={t("report_incident.placeholders.title")}
                    {...field}
                  />
                )}
              />
            </BaseField>

            {/* status */}
            {shouldShowStatus && (
              <BaseField
                label={t("report_incident.fields.status") + "*"}
                error={errors.status?.message}>
                <Controller
                  control={control}
                  name="status"
                  rules={{
                    required: t("report_incident.errors.status_required"),
                  }}
                  render={({ field }) => (
                    <BaseRadioCardRoot
                      value={field.value}
                      onValueChange={(e: any) => field.onChange(e.value)}
                      w="full">
                      <SimpleGrid columns={{ base: 2, md: 4 }} gap={3}>
                        {statusLevels.map((lvl) => (
                          <BaseRadioCard
                            key={lvl.value}
                            value={lvl.value}
                            label={lvl.label}
                            colorPalette={lvl.color}
                          />
                        ))}
                      </SimpleGrid>
                    </BaseRadioCardRoot>
                  )}
                />
              </BaseField>
            )}

            {/*  incident type */}
            <BaseField
              label={t("report_incident.fields.type") + "*"}
              error={errors.type?.message}>
              <Controller
                control={control}
                name="type"
                rules={{ required: t("report_incident.errors.type_required") }}
                render={({ field }) => (
                  <BaseRadioCardRoot
                    value={field.value}
                    onValueChange={(e: any) => {
                      field.onChange(e.value);
                      onTypeChange(e.value);
                    }}
                    w="full">
                    {/* as many per row as fit: the longest names overlapped at five */}
                    <SimpleGrid minChildWidth="10rem" gap={3}>
                      {incidentTypes.map((type) => (
                        <BaseRadioCard
                          w="full"
                          minW="fit-content"
                          maxH="fit-content"
                          key={type.value}
                          value={type.value}
                          label={type.label}
                        />
                      ))}
                    </SimpleGrid>
                  </BaseRadioCardRoot>
                )}
              />
            </BaseField>

            {/* classification: set by the type, chosen only where the type carries none (IC-12) */}
            <IncidentClassificationField
              control={control}
              setValue={setValue}
              error={errors.classification_id?.message}
            />

            {/*  severity  */}
            <BaseField
              label={t("report_incident.fields.severity") + "*"}
              error={errors.severity?.message}>
              <Controller
                control={control}
                name="severity"
                rules={{
                  required: t("report_incident.errors.severity_required"),
                }}
                render={({ field }) => (
                  <BaseRadioCardRoot
                    value={field.value}
                    onValueChange={(e: any) => field.onChange(e.value)}
                    w="full">
                    <SimpleGrid columns={{ base: 2, md: 4 }} gap={3}>
                      {severityLevels.map((lvl) => (
                        <BaseRadioCard
                          key={lvl.value}
                          value={lvl.value}
                          label={lvl.label}
                          colorPalette={lvl.color}
                        />
                      ))}
                    </SimpleGrid>
                  </BaseRadioCardRoot>
                )}
              />
            </BaseField>

            {/*  description */}
            <BaseField
              label={t("report_incident.fields.description")}
              error={errors.description?.message}>
              <Controller
                control={control}
                name="description"
                render={({ field }) => (
                  <Textarea
                    {...field}
                    value={field.value || ""}
                    placeholder={t("report_incident.placeholders.description")}
                    rows={4}
                  />
                )}
              />
            </BaseField>
          </VStack>
        </BaseCard>

        {/* location & time */}
        <BaseCard title={t("report_incident.sections.location_time")}>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            {/* site */}
            <BaseField
              label={t("report_incident.fields.site") + "*"}
              error={errors.site_id?.message}>
              <Controller
                control={control}
                name="site_id"
                rules={{ required: t("report_incident.errors.site_required") }}
                render={({ field }) => (
                  <BaseSelect
                    autoSelectSingle
                    placeholder={t("report_incident.fields.site")}
                    options={siteOptions}
                    loading={isLoadingSites}
                    value={field.value ? [field.value] : []}
                    onValueChange={(e: any) => {
                      if (e.value[0] !== field.value) {
                        // They belong to the site that was chosen before.
                        setValue("asset_id", "");
                        setValue("building_id", "");
                        setValue("floor_id", "");
                      }
                      field.onChange(e.value[0]);
                    }}
                  />
                )}
              />
            </BaseField>

            {/* location */}
            <BaseField
              label={t("report_incident.fields.location")}
              error={errors.specific_location?.message}>
              <Controller
                control={control}
                name="specific_location"
                render={({ field }) => (
                  <Input
                    {...field}
                    value={field.value || ""}
                    onChange={(e) => field.onChange(e.target.value)}
                    placeholder={t("report_incident.placeholders.location")}
                  />
                )}
              />
            </BaseField>

            <IncidentLinkFields
              control={control}
              setValue={setValue}
              errors={errors}
              incident={incidentData?.data?.data}
            />

            {/* date */}
            <BaseField
              label={t("report_incident.fields.date") + "*"}
              error={errors.date?.message}>
              <Controller
                control={control}
                name="date"
                rules={{
                  required: t("report_incident.errors.date_required"),
                }}
                render={({ field }) => (
                  <Input
                    {...field}
                    value={field.value || ""}
                    onChange={(e) => field.onChange(e.target.value)}
                    type="date"
                  />
                )}
              />
            </BaseField>

            {/* time */}
            <BaseField
              label={t("report_incident.fields.time") + "*"}
              error={errors.time?.message}>
              <Controller
                rules={{
                  required: t("report_incident.errors.time_required"),
                }}
                control={control}
                name="time"
                render={({ field }) => (
                  <Input
                    {...field}
                    value={field.value || ""}
                    onChange={(e) => field.onChange(e.target.value)}
                    type="time"
                  />
                )}
              />
            </BaseField>
          </SimpleGrid>
        </BaseCard>

        {/* people involved (injured/affected persons & witnesses) */}
        <BaseCard title={t("report_incident.sections.people")}>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={6}>
            {/* injured/affected persons */}
            <Controller
              control={control}
              name="injured_affected_persons"
              render={({ field }) => (
                <BaseTagInput
                  label={t("report_incident.fields.injured")}
                  placeholder={t("report_incident.placeholders.injured")}
                  value={field.value}
                  onChange={field.onChange}
                  colorPalette="red"
                />
              )}
            />

            {/* witnesses persons*/}
            <Controller
              control={control}
              name="witnesses"
              render={({ field }) => (
                <BaseTagInput
                  label={t("report_incident.fields.witnesses")}
                  placeholder={t("report_incident.placeholders.witnesses")}
                  value={field.value}
                  onChange={field.onChange}
                  colorPalette="blue"
                />
              )}
            />
          </SimpleGrid>
        </BaseCard>

        {/* action taken description */}
        <BaseCard title={t("report_incident.sections.action_taken")}>
          <BaseField error={errors.immediate_actions_taken?.message}>
            <Controller
              control={control}
              name="immediate_actions_taken"
              render={({ field }) => (
                <Textarea
                  placeholder={t("report_incident.placeholders.action")}
                  value={field.value || ""}
                  onChange={field.onChange}
                />
              )}
            />
          </BaseField>
        </BaseCard>

        {/* contributing factors */}
        <BaseCard title={t("report_incident.sections.factors")}>
          <Controller
            control={control}
            name="contributing_factors"
            render={({ field }) => (
              <SimpleGrid columns={{ base: 2, md: 3, lg: 4 }} gap={3}>
                {contributingFactors.map((factor) => (
                  <BaseCheckboxCard
                    key={factor.value}
                    value={factor.value}
                    label={factor.label}
                    checked={field.value.includes(factor.value)}
                    onCheckedChange={(e: any) => {
                      const newValue = e.checked
                        ? [...field.value, factor.value]
                        : field.value.filter((v) => v !== factor.value);
                      field.onChange(newValue);
                    }}
                  />
                ))}
              </SimpleGrid>
            )}
          />
        </BaseCard>

        {/* additional comments */}
        <BaseCard title={t("report_incident.sections.comments")}>
          <BaseField error={errors.additional_comments?.message}>
            <Controller
              control={control}
              name="additional_comments"
              render={({ field }) => (
                <Textarea
                  placeholder={t("report_incident.placeholders.comments")}
                  value={field.value || ""}
                  onChange={field.onChange}
                />
              )}
            />
          </BaseField>
        </BaseCard>
        {/* upload images */}
        <BaseCard title={t("report_incident.sections.evidence")}>
          <Controller
            control={control}
            name="media"
            render={({ field }) => (
              <BaseMultipleImageUpload
                value={field.value || []}
                onChange={field.onChange}
                maxFiles={3}
                label={t("report_incident.sections.take_photo", "Add Photo")}
                uploadingText={t(
                  "corrective.create.form.uploading",
                  "Uploading...",
                )}
              />
            )}
          />
        </BaseCard>
      </VStack>
    </form>
  );
}
