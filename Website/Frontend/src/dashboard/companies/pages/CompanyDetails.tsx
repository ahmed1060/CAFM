import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import TopBar from "@/core/components/layout/pages/Topbar";
import {
  Badge,
  Box,
  Button,
  Container,
  Grid,
  GridItem,
  HStack,
  Icon,
  SimpleGrid,
  Skeleton,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { Link, useNavigate, useParams } from "react-router";
import { useGetCompanyById } from "../hooks/companiesQueries";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BasicCard from "@/core/components/ui/cards/BasicCard";
import { formatDateTime, timeAgo } from "@/core/utils/dateTime";
import {
  companyIndustryOptions,
  companyTypeOptions,
} from "../utils/company.constants";
import {
  siteStatusOptions,
  siteTypeOptions,
  contractTypeOptions,
} from "@/dashboard/sites/utils/sites.constants";
import {
  LuBuilding2,
  LuCalendar,
  LuCheck,
  LuClock,
  LuGlobe,
  LuMail,
  LuMapPin,
  LuPackage,
  LuPhone,
  LuShield,
  LuUsers,
  LuX,
} from "react-icons/lu";
import { GoGear } from "react-icons/go";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

/* ─────────────── helpers ─────────────── */

function BoolBadge({ value }: { value: boolean }) {
  const { t } = useTranslation();
  return value ? (
    <Badge colorPalette="green" gap={1}>
      <Icon as={LuCheck} /> {t("form.yes")}
    </Badge>
  ) : (
    <Badge colorPalette="red" gap={1}>
      <Icon as={LuX} /> {t("form.no")}
    </Badge>
  );
}

function DetailRow({
  label,
  children,
}: {
  label: string;
  children: React.ReactNode;
}) {
  return (
    <HStack
      justify="space-between"
      py={2}
      borderBottomWidth="1px"
      borderColor="gray.100">
      <Text fontSize="sm" color="gray.500" minW={{ base: "24", md: "40" }}>
        {label}
      </Text>
      <Box textAlign="end" minW={0} wordBreak="break-word">{children}</Box>
    </HStack>
  );
}

/* ─────────────── page ─────────────── */

export default function CompanyDetails() {
  const { id } = useParams<{ id: string }>();
  const { t } = useTranslation("companies");
  const { i18n } = useTranslation();
  const lang = i18n.language as "en" | "ar";

  const navigate = useNavigate();
  const { data, isLoading, error } = useGetCompanyById(id!);
  const company = data?.data?.data;

  const typeLabelKey = companyTypeOptions.find(
    (o) => String(o.value) === String(company?.type),
  )?.label;
  const industryLabelKey = companyIndustryOptions.find(
    (o) => String(o.value) === String(company?.industry),
  )?.label;

  if (error && !data) return <LoadErrorState error={error} onBack={() => navigate("/clients")} />;

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        {/* ── top bar ── */}
        <Skeleton
          loading={isLoading}
          h={isLoading ? "80px" : "auto"}
          borderRadius="xl">
          <TopBar
            title={company?.name ?? "—"}
            description={`${t("header.title")} · ID #${company?.id ?? ""}`}>
            <PermissionGuard permission="companies.edit">
              <Button asChild size="sm" variant="outline"><Link to={`/clients/edit/${id}`}>
                  <Icon as={GoGear} />
                  {t("actions.edit")}
                </Link></Button>
            </PermissionGuard>
          </TopBar>
        </Skeleton>

        {/* ── stats row ── */}
        <SimpleGrid columns={{ base: 1, sm: 2, md: 3, lg: 3 }} gap={4}>
          <Skeleton loading={isLoading} borderRadius="xl">
            <BasicCard
              title={t("table.sites")}
              value={`${company?.sites_count ?? 0} / ${company?.max_sites ?? 0}`}
              icon={<LuBuilding2 />}
              iconBg="blue.50"
              iconColor="blue.500"
            />
          </Skeleton>
          <Skeleton loading={isLoading} borderRadius="xl">
            <BasicCard
              title={t("table.assets")}
              value={`${company?.assets_count ?? 0} / ${company?.max_assets ?? 0}`}
              icon={<LuPackage />}
              iconBg="purple.50"
              iconColor="purple.500"
            />
          </Skeleton>
          <Skeleton loading={isLoading} borderRadius="xl">
            <BasicCard
              title={t("table.users")}
              value={`${company?.users_count ?? 0} / ${company?.max_users ?? 0}`}
              icon={<LuUsers />}
              iconBg="green.50"
              iconColor="green.500"
            />
          </Skeleton>
        </SimpleGrid>

        {/* ── main grid ── */}
        <Grid
          templateColumns={{ base: "minmax(0, 1fr)", lg: "3fr 2fr" }}
          gap={5}
          alignItems="start">
          {/* LEFT column */}
          <VStack align="stretch" gap={5}>
            {/* General Info */}
            <Skeleton loading={isLoading} borderRadius="xl">
              <BaseCard
                title={t("details.general_info") || "General Information"}>
                <VStack align="stretch" gap={0} divideY="1px">
                  <DetailRow label={t("table.company_name") || "Name"}>
                    <Text fontWeight="semibold">{company?.name || "—"}</Text>
                  </DetailRow>
                  <DetailRow label={t("table.type") || "Type"}>
                    <Badge colorPalette="blue">
                      {typeLabelKey ? t(`types.${company?.type}`, { defaultValue: typeLabelKey }) : "—"}
                    </Badge>
                  </DetailRow>
                  <DetailRow label={t("table.industry") || "Industry"}>
                    <Badge colorPalette="gray">
                      {industryLabelKey
                        ? t(`industries.${company?.industry}`, { defaultValue: industryLabelKey })
                        : "—"}
                    </Badge>
                  </DetailRow>
                  <DetailRow label={t("table.headquarters") || "Headquarters"}>
                    <HStack gap={1}>
                      <Icon as={LuMapPin} color="gray.500" size="sm" />
                      <Text>{company?.headquarters || "—"}</Text>
                    </HStack>
                  </DetailRow>
                  <DetailRow
                    label={t("table.contact_email") || "Contact Email"}>
                    <HStack gap={1}>
                      <Icon as={LuMail} color="gray.500" size="sm" />
                      <Text>{company?.contact_email || "—"}</Text>
                    </HStack>
                  </DetailRow>
                  {company?.procurement_email && (
                    <DetailRow
                      label={
                        t("details.procurement_email") || "Procurement Email"
                      }>
                      <HStack gap={1}>
                        <Icon as={LuMail} color="gray.500" size="sm" />
                        <Text>{company.procurement_email}</Text>
                      </HStack>
                    </DetailRow>
                  )}
                  {company?.backoffice_email && (
                    <DetailRow
                      label={
                        t("details.backoffice_email") || "Backoffice Email"
                      }>
                      <HStack gap={1}>
                        <Icon as={LuMail} color="gray.500" size="sm" />
                        <Text>{company.backoffice_email}</Text>
                      </HStack>
                    </DetailRow>
                  )}
                  <DetailRow label={t("table.contact_phone") || "Phone"}>
                    <HStack gap={1}>
                      <Icon as={LuPhone} color="gray.500" size="sm" />
                      <Text><bdi>{company?.contact_phone || "—"}</bdi></Text>
                    </HStack>
                  </DetailRow>
                  <DetailRow label={t("details.created_at") || "Created At"}>
                    <HStack gap={1}>
                      <Icon as={LuCalendar} color="gray.500" size="sm" />
                      <Text>
                        {company?.created_at
                          ? formatDateTime(company.created_at, "YYYY-MM-DD")
                          : "—"}
                      </Text>
                    </HStack>
                  </DetailRow>
                  <DetailRow label={t("details.updated_at") || "Last Updated"}>
                    <HStack gap={1}>
                      <Icon as={LuClock} color="gray.500" size="sm" />
                      <Text>
                        {company?.updated_at
                          ? timeAgo(company.updated_at, i18n.language)
                          : "—"}
                      </Text>
                    </HStack>
                  </DetailRow>
                </VStack>
              </BaseCard>
            </Skeleton>

            {/* Sites list */}
            <Skeleton loading={isLoading} borderRadius="xl">
              <BaseCard
                title={
                  <HStack justify="space-between" w="full">
                    <Text fontWeight="semibold">
                      {t("table.sites") || "Sites"} (
                      {company?.sites?.length ?? 0})
                    </Text>
                    <Button asChild size="xs" variant="outline"><Link to={`/sites?company_id=${id}`}>
                        {t("actions.view_all") || "View All"}
                      </Link></Button>
                  </HStack>
                }>
                {!company?.sites || company.sites.length === 0 ? (
                  <Text
                    color="gray.500"
                    fontSize="sm"
                    py={4}
                    textAlign="center">
                    {t("details.no_sites") || "No sites found"}
                  </Text>
                ) : (
                  <VStack align="stretch" gap={3} mt={2}>
                    {company.sites.map((site) => {
                      const siteStatus = siteStatusOptions.find(
                        (s) => String(s.value) === String(site.status),
                      );
                      const siteType = siteTypeOptions.find(
                        (s) => String(s.value) === String(site.site_type),
                      );
                      const contract = contractTypeOptions.find(
                        (c) => String(c.value) === String(site.contract_type),
                      );

                      return (
                        <Box
                          key={site.id}
                          p={4}
                          borderRadius="lg"
                          borderWidth="1px"
                          borderColor="gray.100"
                          _hover={{ borderColor: "brand.200", shadow: "sm" }}
                          transition="all 0.15s">
                          <HStack justify="space-between" mb={2}>
                            <VStack align="start" gap={0}>
                              <Text fontWeight="semibold">
                                {site.name?.[lang] || site.name?.en || "—"}
                              </Text>
                              <Text fontSize="xs" color="gray.500">
                                #{site.site_code}
                              </Text>
                            </VStack>
                            <HStack gap={2}>
                              {siteType && (
                                <Badge
                                  colorPalette={siteType.color}
                                  variant="subtle"
                                  size="sm">
                                  {siteType.label}
                                </Badge>
                              )}
                              {siteStatus && (
                                <Badge
                                  colorPalette={siteStatus.color}
                                  size="sm">
                                  {siteStatus.label}
                                </Badge>
                              )}
                            </HStack>
                          </HStack>

                          <Grid
                            templateColumns="repeat(2, 1fr)"
                            gap={2}
                            fontSize="xs"
                            color="gray.500">
                            <GridItem>
                              <HStack gap={1}>
                                <Icon as={LuMapPin} size="xs" />
                                <Text>
                                  {site.address?.[lang] ||
                                    site.address?.en ||
                                    "—"}
                                  , {site.city}
                                </Text>
                              </HStack>
                            </GridItem>
                            <GridItem>
                              <HStack gap={1}>
                                <Icon as={LuGlobe} size="xs" />
                                <Text>{site.country}</Text>
                              </HStack>
                            </GridItem>
                            {contract && (
                              <GridItem>
                                <HStack gap={1}>
                                  <Icon as={LuShield} size="xs" />
                                  <Text>{contract.label}</Text>
                                </HStack>
                              </GridItem>
                            )}
                            <GridItem>
                              <HStack gap={1}>
                                <Icon as={LuClock} size="xs" />
                                <Text>
                                  {site.working_hours_start?.slice(0, 5)} –{" "}
                                  {site.working_hours_end?.slice(0, 5)}
                                </Text>
                              </HStack>
                            </GridItem>
                          </Grid>
                        </Box>
                      );
                    })}
                  </VStack>
                )}
              </BaseCard>
            </Skeleton>
          </VStack>

          {/* RIGHT column */}
          <VStack align="stretch" gap={5}>
            {/* Feature Flags */}
            <Skeleton loading={isLoading} borderRadius="xl">
              <BaseCard title={t("details.features") || "Features"}>
                <VStack align="stretch" gap={0} divideY="1px">
                  <DetailRow
                    label={t("details.multi_site") || "Multi-Site Management"}>
                    <BoolBadge
                      value={company?.enable_multi_site_management ?? false}
                    />
                  </DetailRow>
                  <DetailRow
                    label={t("details.sla_config") || "SLA Configuration"}>
                    <BoolBadge
                      value={company?.require_sla_configuration ?? false}
                    />
                  </DetailRow>
                  <DetailRow
                    label={
                      t("details.procurement") || "Procurement Integration"
                    }>
                    <BoolBadge
                      value={company?.enable_procurement_integration ?? false}
                    />
                  </DetailRow>
                  <DetailRow label={t("details.two_factor") || "2FA Required"}>
                    <BoolBadge value={company?.two_factor_required ?? false} />
                  </DetailRow>
                </VStack>
              </BaseCard>
            </Skeleton>

            {/* Notification Settings */}
            <Skeleton loading={isLoading} borderRadius="xl">
              <BaseCard
                title={t("details.notifications") || "Notification Settings"}>
                <VStack align="stretch" gap={0} divideY="1px">
                  {(
                    [
                      ["email", t("details.notif_email") || "Email"],
                      ["push", t("details.notif_push") || "Push"],
                      [
                        "sla_breach_alerts",
                        t("details.notif_sla") || "SLA Breach Alerts",
                      ],
                      [
                        "daily_summary",
                        t("details.notif_daily") || "Daily Summary",
                      ],
                      [
                        "weekly_report",
                        t("details.notif_weekly") || "Weekly Report",
                      ],
                    ] as [
                      keyof NonNullable<
                        typeof company
                      >["notification_settings"],
                      string,
                    ][]
                  ).map(([key, label]) => (
                    <DetailRow key={key} label={label}>
                      <BoolBadge
                        value={
                          (company?.notification_settings?.[key] as boolean) ??
                          false
                        }
                      />
                    </DetailRow>
                  ))}
                </VStack>
              </BaseCard>
            </Skeleton>
          </VStack>
        </Grid>
      </VStack>
    </Container>
  );
}
