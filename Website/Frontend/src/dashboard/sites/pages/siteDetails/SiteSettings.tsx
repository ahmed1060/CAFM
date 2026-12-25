import { message } from "@/core/lib/zodMessage";
import {
  Box,
  Button,
  Container,
  Heading,
  HStack,
  Input,
  SimpleGrid,
  Text,
  VStack,
  Icon,
  Separator,
  Link,
} from "@chakra-ui/react";
import { useParams, useNavigate } from "react-router";
import { useGetSiteDetails } from "../../hooks/sitesQueries";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  siteStatusOptions,
  siteTypeOptions,
} from "../../utils/sites.constants";
import { useCompanySiteManagerOptions } from "../../hooks/companySiteManagers";
import {
  LuBuilding2,
  LuMapPin,
  LuSettings2,
  LuLayoutGrid,
  LuActivity,
  LuArrowRight,
  LuPower,
  LuTrash2,
} from "react-icons/lu";
import { useForm, Controller, type Resolver } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useUpdateSite,
  useDeleteSite,
  useDeactivateSite,
} from "../../hooks/sitesMutations";
import BaseConfirm from "@/core/components/ui/dialogs/BaseConfirm";
import type { SiteType } from "../../types/sites.types";
import * as z from "zod";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import SiteAssetCategoriesCard from "../../components/SiteAssetCategories/SiteAssetCategoriesCard";
import SiteDepartmentsCard from "../../components/SiteDepartments/SiteDepartmentsCard";
import SiteDomainField from "../../components/SiteDomainField";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

const siteSchema = z.object({
  name: z.object({
    en: z.string().min(1, message("form.required")),
    ar: z.string().min(1, message("form.required")),
  }),
  site_type: z.coerce.number().min(1, message("form.required")),
  site_domain: z.coerce.number().min(1, message("form.required")),
  status: z.coerce.number().min(1, message("form.required")),
  address: z.object({
    en: z.string().min(1, message("form.required")),
    ar: z.string().min(1, message("form.required")),
  }),
  city: z.string().min(1, message("form.required")),
  country: z.string().min(1, message("form.required")),
  latitude: z.coerce
    .number()
    .min(-90, message("form.latitude"))
    .max(90, message("form.latitude")),
  longitude: z.coerce
    .number()
    .min(-180, message("form.longitude"))
    .max(180, message("form.longitude")),
  qr_scan_radius_meters: z.coerce.number().min(0, message("form.not_negative")).optional(),
  zones: z.coerce.number().min(0),
  building: z.coerce.number().min(0),
  site_manager_id: z.coerce.number().optional().nullable(),
  company_id: z.coerce.number().min(1, message("form.required")),
});

type SiteSettingsValues = z.infer<typeof siteSchema>;

function siteToFormValues(site: SiteType): SiteSettingsValues {
  return {
    name: { en: site.name?.en || "", ar: site.name?.ar || "" },
    site_type: site.site_type,
    site_domain: site.site_domain ?? 1,
    status: site.status,
    address: { en: site.address?.en || "", ar: site.address?.ar || "" },
    city: site.city || "",
    country: site.country || "",
    zones: site.zones_count || 0,
    building: site.building_count || 0,
    latitude: site.latitude ?? 0,
    longitude: site.longitude ?? 0,
    qr_scan_radius_meters: site.qr_scan_radius_meters ?? 100,
    site_manager_id: site.site_manager_id ?? null,
    company_id: site.company_id ?? 0,
  };
}

function SiteSettingsForm({ site }: { site: SiteType }) {
  const { t } = useTranslation("sites");
  const siteStatuses = useEnumOptions(siteStatusOptions);
  const siteTypes = useEnumOptions(siteTypeOptions);
  const { id } = useParams();
  const navigate = useNavigate();
  const [isDeactivateOpen, setIsDeactivateOpen] = useState(false);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);

  const { mutate: updateSite, isPending: isUpdating } = useUpdateSite(id!);
  const { mutate: deleteSite, isPending: isDeleting } = useDeleteSite();
  const { mutate: deactivateSite, isPending: isDeactivating } =
    useDeactivateSite(id!);

  // The company is read-only here, so the site manager list is the site's company's.
  const { options: siteManagers, isLoading: isLoadingManagers } =
    useCompanySiteManagerOptions(site.company_id);

  const { data: _companys, isLoading: companysLoading } = useGetAllCompanies({});
  const companys = _companys?.data?.data || [];

  const companyOptions = companys?.map((c) => ({
    label: c.name,
    value: String(c.id),
  }));

  const {
    register,
    handleSubmit,
    control,
    formState: { errors },
  } = useForm<SiteSettingsValues>({
    resolver: zodResolver(
      siteSchema,
    ) as unknown as Resolver<SiteSettingsValues>,
    defaultValues: siteToFormValues(site),
  });

  const onSubmit = (values: SiteSettingsValues) => {
    // Zones and buildings are counts the backend works out; it ignores them on update, so they
    // aren't sent (P1-23, FRM-09).
    const { zones, building, ...withoutCounts } = values;
    const { site_manager_id, ...rest } = withoutCounts;
    updateSite(site_manager_id == null ? rest : withoutCounts);
  };

  const handleDeactivate = () => {
    if (site?.status === 2) {
      updateSite({ status: 1 });
    } else {
      setIsDeactivateOpen(true);
    }
  };

  const onConfirmDeactivate = () => {
    deactivateSite(undefined, {
      onSuccess: () => {
        setIsDeactivateOpen(false);
      },
    });
  };

  const handleDelete = () => {
    setIsDeleteOpen(true);
  };

  const onConfirmDelete = () => {
    deleteSite(id as string, {
      onSuccess: () => {
        setIsDeleteOpen(false);
        navigate("/sites");
      },
    });
  };

  return (
    <>
      <BaseConfirm
        open={isDeactivateOpen}
        onOpenChange={setIsDeactivateOpen}
        onConfirm={onConfirmDeactivate}
        title={t("settings.deactivate_site")}
        description={
          t("settings.deactivate_confirm") ||
          "Are you sure you want to deactivate this site?"
        }
        confirmText={t("settings.deactivate")}
        isPending={isDeactivating}
      />
      <BaseConfirm
        open={isDeleteOpen}
        onOpenChange={setIsDeleteOpen}
        onConfirm={onConfirmDelete}
        title={t("settings.delete_site")}
        description={t("settings.delete_confirm")}
        confirmText={t("settings.delete_site")}
        isPending={isDeleting}
      />
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack alignItems="stretch" gap="8">
          <HStack justifyContent="space-between" pt="4" gap="4">
            <VStack alignItems="flex-start" gap="1">
              <Heading size="xl">{t("settings.header.title")}</Heading>
              <Text color="gray.500">{t("settings.header.description")}</Text>
            </VStack>

            <Button type="submit" loading={isUpdating}>
              {t("settings.save_settings")}
            </Button>
          </HStack>

          <SimpleGrid columns={{ base: 1, lg: 2 }} gap="6">
            <BaseCard
              title={
                <HStack>
                  <Icon as={LuBuilding2} color="blue.500" />
                  <Text>{t("settings.basic_info")}</Text>
                </HStack>
              }>
              <VStack alignItems="stretch" gap="4">
                <BaseField
                  label={t("form.site_name_en")}
                  error={errors.name?.en?.message}>
                  <Input
                    {...register("name.en")}
                    placeholder={t("form.site_name_en")}
                  />
                </BaseField>
                <BaseField
                  label={t("form.site_name_ar")}
                  error={errors.name?.ar?.message}>
                  <Input
                    {...register("name.ar")}
                    placeholder={t("form.site_name_ar")}
                  />
                </BaseField>
                <SimpleGrid columns={2} gap="4">
                  <Controller
                    name="site_type"
                    control={control}
                    render={({ field }) => (
                      <BaseField
                        label={t("form.site_type")}
                        error={errors.site_type?.message}>
                        <BaseSelect
                          options={siteTypes}
                          value={field.value ? [String(field.value)] : []}
                          onValueChange={(e) =>
                            field.onChange(parseInt(e.value[0]))
                          }
                          placeholder={t("form.site_type")}
                        />
                      </BaseField>
                    )}
                  />
                  <Controller
                    name="status"
                    control={control}
                    render={({ field }) => (
                      <BaseField
                        label={t("filters.status")}
                        error={errors.status?.message}>
                        <BaseSelect
                          options={siteStatuses}
                          value={field.value ? [String(field.value)] : []}
                          onValueChange={(e) =>
                            field.onChange(parseInt(e.value[0]))
                          }
                          placeholder={t("filters.status")}
                        />
                      </BaseField>
                    )}
                  />
                </SimpleGrid>
                <SiteDomainField
                  control={control}
                  name="site_domain"
                  error={errors.site_domain?.message}
                />
                <SimpleGrid columns={2} gap="4">
                  {/* site manager */}
                  <Controller
                    name="site_manager_id"
                    control={control}
                    render={({ field }) => (
                      <BaseField
                        label={t("form.site_manager")}
                        error={errors.site_manager_id?.message}>
                        <BaseSelect
                          options={siteManagers}
                          loading={isLoadingManagers}
                          value={field.value ? [String(field.value)] : []}
                          onValueChange={(e) =>
                            field.onChange(
                              e.value[0] ? parseInt(e.value[0]) : null,
                            )
                          }
                          placeholder={t("form.site_manager")}
                        />
                      </BaseField>
                    )}
                  />

                  {/* company */}
                  <Controller
                    name="company_id"
                    control={control}
                    render={({ field }) => (
                      <BaseField
                        label={t("form.company")}
                        helperText={t("form.company_locked")}
                        error={errors.company_id?.message}>
                        <BaseSelect
                          loading={companysLoading}
                          options={companyOptions}
                          disabled
                          value={field.value ? [String(field.value)] : []}
                          onValueChange={(e) =>
                            field.onChange(parseInt(e.value[0]))
                          }
                          placeholder={t("form.company")}
                        />
                      </BaseField>
                    )}
                  />
                </SimpleGrid>
              </VStack>
            </BaseCard>

            <BaseCard
              title={
                <HStack>
                  <Icon as={LuMapPin} color="green.500" />
                  <Text>{t("settings.location_info")}</Text>
                </HStack>
              }>
              <VStack alignItems="stretch" gap="4">
                <BaseField
                  label={t("form.address_en")}
                  error={errors.address?.en?.message}>
                  <Input
                    {...register("address.en")}
                    placeholder={t("form.address_en")}
                  />
                </BaseField>
                <BaseField
                  label={t("form.address_ar")}
                  error={errors.address?.ar?.message}>
                  <Input
                    {...register("address.ar")}
                    placeholder={t("form.address_ar")}
                  />
                </BaseField>
                <SimpleGrid columns={2} gap="4">
                  <BaseField
                    label={t("form.city")}
                    error={errors.city?.message}>
                    <Input {...register("city")} placeholder={t("form.city")} />
                  </BaseField>
                  <BaseField
                    label={t("form.country")}
                    error={errors.country?.message}>
                    <Input
                      {...register("country")}
                      placeholder={t("form.country")}
                    />
                  </BaseField>
                </SimpleGrid>
                <BaseField
                  label={t("settings.latitude")}
                  error={errors.latitude?.message}>
                  <Input
                    {...register("latitude", { valueAsNumber: true })}
                    type="number"
                    step="any"
                    placeholder={t("settings.latitude")}
                  />
                </BaseField>
                <BaseField
                  label={t("settings.longitude")}
                  error={errors.longitude?.message}>
                  <Input
                    {...register("longitude", { valueAsNumber: true })}
                    type="number"
                    step="any"
                    placeholder={t("settings.longitude")}
                  />
                </BaseField>
                {/* qr scan radius meters */}
                <BaseField
                  label={t("settings.qr_scan_radius_meters")}
                  error={errors.qr_scan_radius_meters?.message}>
                  <Input
                    {...register("qr_scan_radius_meters", { valueAsNumber: true })}
                    type="number"
                    step="any"
                    placeholder="100"
                  />
                </BaseField>
              </VStack>
            </BaseCard>

            <BaseCard
              title={
                <HStack>
                  <Icon as={LuLayoutGrid} color="orange.500" />
                  <Text>{t("settings.site_structure")}</Text>
                </HStack>
              }>
              <SimpleGrid columns={2} gap="4">
                <BaseField
                  label={t("form.zones")}
                  error={errors.zones?.message}>
                  <Input
                    type="number"
                    readOnly
                    {...register("zones", { valueAsNumber: true })}
                    placeholder="0"
                  />
                </BaseField>
                <BaseField
                  label={t("form.buildings")}
                  error={errors.building?.message}>
                  <Input
                    type="number"
                    readOnly
                    {...register("building", { valueAsNumber: true })}
                    placeholder="0"
                  />
                </BaseField>
              </SimpleGrid>
            </BaseCard>

            <BaseCard
              title={
                <HStack>
                  <Icon as={LuSettings2} color="cyan.500" />
                  <Text>{t("settings.sla_config")}</Text>
                </HStack>
              }>
              <VStack alignItems="flex-start" gap="4">
                <Text fontSize="sm" color="gray.500">
                  {t("settings.sla_description")}
                </Text>
                <Link asChild w="full">
                  <a href={`/sites/${id}/sla`}>
                    <Button
                      variant="outline"
                      w="full"
                      justifyContent="space-between">
                      <Text
                        overflow="hidden"
                        textOverflow="ellipsis"
                        whiteSpace="nowrap">
                        {t("settings.manage_sla")}
                      </Text>
                      <Icon as={LuArrowRight} className="rtl-flip" />
                    </Button>
                  </a>
                </Link>
              </VStack>
            </BaseCard>

            <BaseCard
              title={
                <HStack>
                  <Icon as={LuActivity} color="pink.500" />
                  <Text>{t("settings.stats_read_only")}</Text>
                </HStack>
              }>
              <SimpleGrid columns={2} gap="4">
                <VStack alignItems="stretch" gap="0">
                  <Text fontSize="xs" color="gray.500" fontWeight="bold">
                    {t("overview.total_assets").toUpperCase()}
                  </Text>
                  <Text fontSize="xl" fontWeight="semibold">
                    {site?.assets_count || 0}
                  </Text>
                </VStack>
                <VStack alignItems="stretch" gap="0">
                  <Text fontSize="xs" color="gray.500" fontWeight="bold">
                    {t("overview.active_assets").toUpperCase()}
                  </Text>
                  <Text fontSize="xl" fontWeight="semibold" color="green.500">
                    {site?.active_assets_count || 0}
                  </Text>
                </VStack>
                <VStack alignItems="stretch" gap="0">
                  <Text fontSize="xs" color="gray.500" fontWeight="bold">
                    {t("overview.employees").toUpperCase()}
                  </Text>
                  <Text fontSize="xl" fontWeight="semibold">
                    {site?.users_count || 0}
                  </Text>
                </VStack>
                <VStack alignItems="stretch" gap="0">
                  <Text fontSize="xs" color="gray.500" fontWeight="bold">
                    {t("overview.total_open_requests").toUpperCase()}
                  </Text>
                  <Text fontSize="xl" fontWeight="semibold" color="red.500">
                    {site?.open_requests_count || 0}
                  </Text>
                </VStack>
              </SimpleGrid>
            </BaseCard>
          </SimpleGrid>

          <BaseCard
            title={<Text fontWeight="bold">{t("settings.danger_zone")}</Text>}
            borderColor="red.100"
            borderWidth="1px"
            bg="red.50/30">
            <VStack alignItems="stretch" gap="6">
              <HStack
                justifyContent="space-between"
                alignItems="center"
                bg="red.50"
                p="4"
                rounded="md">
                <VStack alignItems="flex-start" gap="0">
                  <Text fontWeight="semibold">
                    {t("settings.deactivate_site")}
                  </Text>
                  <Text fontSize="sm" color="gray.600">
                    {t("settings.deactivate_description")}
                  </Text>
                </VStack>
                <Button
                  colorPalette="red"
                  variant="outline"
                  size="xs"
                  onClick={handleDeactivate}
                  loading={site?.status === 2 ? isUpdating : isDeactivating}>
                  <Icon as={LuPower} />
                  {site?.status === 2
                    ? t("settings.activate")
                    : t("settings.deactivate")}
                </Button>
              </HStack>
              <Separator />
              <HStack
                justifyContent="space-between"
                alignItems="center"
                bg="red.50"
                p="4"
                rounded="md">
                <VStack alignItems="flex-start" gap="0">
                  <Text fontWeight="semibold">{t("settings.delete_site")}</Text>
                  <Text fontSize="sm" color="gray.600">
                    {t("settings.delete_description")}
                  </Text>
                </VStack>
                <Button
                  colorPalette="red"
                  variant="outline"
                  size="xs"
                  onClick={handleDelete}
                  loading={isDeleting}>
                  <Icon as={LuTrash2} />
                  {t("settings.delete_site")}
                </Button>
              </HStack>
            </VStack>
          </BaseCard>
        </VStack>
      </form>
    </>
  );
}

export default function SiteSettings() {
  const { id } = useParams();
  const { t } = useTranslation("sites");
  const { data, isLoading } = useGetSiteDetails(id!);
  const site = data?.data?.data as SiteType | undefined;

  if (isLoading) {
    return <Box p="8">{t("settings.loading")}</Box>;
  }

  if (!site) {
    return <Box p="8">{t("settings.header.title")} — Site not found.</Box>;
  }

  return (
    <Container maxW="container.xl" py="8">
      <SiteSettingsForm site={site} />
      {/* Outside the site form: it saves on its own. */}
      <Box mt="8">
        <SiteDepartmentsCard siteId={site.id} />
      </Box>
      <Box mt="8">
        <SiteAssetCategoriesCard siteId={site.id} />
      </Box>
    </Container>
  );
}
