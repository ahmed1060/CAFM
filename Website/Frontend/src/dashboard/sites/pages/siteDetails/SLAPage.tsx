import { Container, VStack } from "@chakra-ui/react";
import { useParams } from "react-router";
import { useGetSiteDetails } from "../../hooks/sitesQueries";
import SLAConfiguration from "../../components/overview/SLAConfiguration";

export default function SLAPage() {
  const { id } = useParams();
  const { data } = useGetSiteDetails(id!);
  const site = data?.data?.data;

  return (
    <Container maxW="container.xl" py="8">
      <VStack alignItems="stretch" gap="6">
        <SLAConfiguration site={site} />
      </VStack>
    </Container>
  );
}
