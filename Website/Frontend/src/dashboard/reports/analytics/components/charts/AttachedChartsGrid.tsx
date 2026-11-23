import { GridItem, SimpleGrid } from "@chakra-ui/react";
import SiteComparisonChart from "./SiteComparison";
import PriorityDistributionChart from "./PriorityDistributionChart";
import ResolutionTimeChart from "./ResolutionTimeChart";
import type {
  PriorityDistributionItem,
  ResolutionTimeDistributionItem,
  SiteComparisonItem,
} from "../../types/analytics.types";

interface AttachedChartsGridProps {
  siteComparison?: SiteComparisonItem[];
  priorityDistribution?: PriorityDistributionItem[];
  resolutionTimeDistribution?: ResolutionTimeDistributionItem[];
}

export default function AttachedChartsGrid({
  siteComparison,
  priorityDistribution,
  resolutionTimeDistribution,
}: AttachedChartsGridProps) {
  return (
    <SimpleGrid
      mt={4}
      w="full"
      templateColumns={{ base: "1fr", md: "repeat(2, 1fr)" }}
      templateRows={{ base: "1fr 1fr", md: "1fr" }}
      gap={4}
    >
      <GridItem rowSpan={{ base: 1, md: 2 }} colSpan={{ base: 1, md: 1 }}>
        <SiteComparisonChart siteComparison={siteComparison} />
      </GridItem>
      <GridItem colSpan={1}>
        <PriorityDistributionChart priorityDistribution={priorityDistribution} />
      </GridItem>
      <GridItem colSpan={1}>
        <ResolutionTimeChart
          resolutionTimeDistribution={resolutionTimeDistribution}
        />
      </GridItem>
    </SimpleGrid>
  );
}
