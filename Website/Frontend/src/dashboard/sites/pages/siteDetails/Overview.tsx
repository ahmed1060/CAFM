import RecordHistory from "@/dashboard/activityLog/components/RecordHistory";
import { Container, SimpleGrid, VStack } from "@chakra-ui/react";
import SiteManagerDetails from "../../components/overview/SiteManagerDetails";
import SLAConfiguration from "../../components/overview/SLAConfiguration";
import SiteLimits from "../../components/overview/SiteLimits";
import LocationDetails from "../../components/overview/LocationDetails";
import SiteStructure from "../../components/overview/SiteStructure";
import MaintenanceStatus from "../../components/overview/MaintenanceStatus";
import SiteInformation from "../../components/overview/SiteInformation";
import { useParams } from "react-router";
import { useGetSiteDetails } from "../../hooks/sitesQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

export default function Overview() {
  const { id } = useParams();
  const { data, isLoading } = useGetSiteDetails(id!);
  const site = data?.data?.data;

  if (isLoading) {
    return <BaseLoader />;
  }

  return (
    <Container>
      <VStack alignItems="stretch" gap="4" pt="4">
        <SiteManagerDetails site={site} />
        <SLAConfiguration site={site} />
        <SiteLimits site={site} />
        <LocationDetails site={site} />
        <SiteStructure site={site} />

        <SimpleGrid columns={{ base: 1, md: 2 }} gap="4">
          <MaintenanceStatus site={site} />
          <SiteInformation site={site} />
        </SimpleGrid>
        <RecordHistory record="Site" id={id} />
      </VStack>
    </Container>
  );
}
